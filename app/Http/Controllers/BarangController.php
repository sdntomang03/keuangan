<?php

namespace App\Http\Controllers;

use App\Exports\BarangTemplateExport;
use App\Jobs\ProcessBarangImport;
use App\Models\Barang;
use App\Models\BarangImportBatch;
use App\Models\Komponen;
use App\Models\Korek;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class BarangController extends Controller
{
    /**
     * 1. Menampilkan halaman View (Form Import & Fitur Pencarian)
     */
    public function index()
    {
        // Mengambil daftar unik untuk filter
        $kategoriList = Barang::select('kategori')->distinct()->pluck('kategori');
        $kodeBelanjaList = Barang::select('kode_belanja')->distinct()->pluck('kode_belanja');

        // Mengambil daftar unik kode rekening beserta namanya untuk dropdown searchable
        $rekeningList = Barang::select('kode_rekening', 'nama_rekening')->distinct()->get();
        $tahunList = Barang::select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');
        $importBatches = auth()->user()->hasRole('admin')
            ? BarangImportBatch::latest()->limit(10)->get()
            : collect();

        return view('barang.index', compact('kategoriList', 'kodeBelanjaList', 'rekeningList', 'tahunList', 'importBatches'));
    }

    public function downloadTemplate()
    {
        return Excel::download(new BarangTemplateExport, 'template_import_barang.xlsx');
    }

    /**
     * 2. Memproses Upload File JSON dari View
     */
    public function import(Request $request)
    {
        $request->validate([
            'file_import' => 'required|file',
            'tahun' => 'required|integer|digits:4|between:1900,2100',
        ]);

        $storedPath = null;
        $batch = null;
        try {
            $file = $request->file('file_import');
            $extension = strtolower($file->getClientOriginalExtension());

            if (! in_array($extension, ['json', 'xlsx', 'xls', 'csv'], true)) {
                return back()->with('error', 'Format file tidak didukung! Gunakan JSON, XLSX, atau CSV.');
            }

            $storedPath = $file->store('barang-imports', 'local');
            if (! $storedPath) {
                throw new \RuntimeException('File impor tidak dapat disimpan.');
            }

            $batch = BarangImportBatch::create([
                'user_id' => $request->user()->id,
                'tahun' => (int) $request->tahun,
                'file_path' => $storedPath,
                'file_name' => $file->getClientOriginalName(),
                'status' => 'queued',
            ]);

            ProcessBarangImport::dispatch($batch->id);

            return back()->with('success', 'File diterima dan diproses di latar belakang. Status impor terlihat di bawah.');
        } catch (Throwable $e) {
            if ($batch) {
                $batch->update([
                    'status' => 'failed',
                    'error' => substr($e->getMessage(), 0, 2000),
                    'finished_at' => now(),
                ]);
            }

            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            Log::error('Error Import Barang: '.$e->getMessage(), ['exception' => $e]);

            return back()->with('error', 'File gagal masuk antrean: '.substr($e->getMessage(), 0, 150));
        }
    }

    public function importStatus(BarangImportBatch $batch)
    {
        return response()->json([
            'status' => $batch->status,
            'error' => $batch->error,
            'finished_at' => $batch->finished_at?->toIso8601String(),
        ]);
    }

    /**
     * 3. API pencarian barang untuk filter halaman dan DataTables server-side.
     */
    public function search(Request $request)
    {
        $nama_barang = $request->query('nama_barang');
        $kode_rekening = $request->query('kode_rekening');
        $kode_belanja = $request->query('kode_belanja'); // Berupa string yang dipisahkan koma
        $kategori = $request->query('kategori');
        $tahun = $request->query('tahun');

        $query = Barang::query();
        if ($request->filled('draw')) {
            $recordsTotal = (clone $query)->count();
        }

        if (! empty($tahun)) {
            $query->where('tahun', $tahun);
        }

        if (! empty($nama_barang)) {
            $query->where('nama_barang', 'like', "%{$nama_barang}%");
        }

        if (! empty($kode_rekening)) {
            $query->where('kode_rekening', $kode_rekening);
        }

        // Filter Checklist Kode Belanja (whereIn)
        if (! empty($kode_belanja)) {
            $kodeArray = explode(',', $kode_belanja);
            $query->whereIn('kode_belanja', $kodeArray);
        }

        if (! empty($kategori)) {
            $query->where('kategori', $kategori);
        }

        if ($request->filled('draw')) {
            $searchValue = trim((string) $request->input('search.value', ''));

            if ($searchValue !== '') {
                $query->where(function ($searchQuery) use ($searchValue): void {
                    foreach (['kode_rekening', 'kode_belanja', 'id_barang', 'nama_barang', 'satuan', 'kategori', 'tahun', 'harga_barang', 'harga_minimal', 'harga_maksimal'] as $column) {
                        $searchQuery->orWhere($column, 'like', '%'.$searchValue.'%');
                    }
                });
            }

            $recordsFiltered = (clone $query)->count();
            $orderColumns = ['kode_rekening', 'kode_belanja', 'id_barang', 'tahun', 'kategori', 'nama_barang', 'harga_barang'];
            $ordered = false;

            foreach ((array) $request->input('order', []) as $order) {
                if (! is_array($order)) {
                    continue;
                }

                $orderColumnIndex = (int) ($order['column'] ?? -1);

                if (isset($orderColumns[$orderColumnIndex])) {
                    $query->orderBy(
                        $orderColumns[$orderColumnIndex],
                        ($order['dir'] ?? null) === 'asc' ? 'asc' : 'desc'
                    );
                    $ordered = true;
                }
            }

            if (! $ordered) {
                $query->orderByDesc('tahun')->orderBy('harga_barang', 'asc');
            }

            $start = max(0, $request->integer('start', 0));
            $length = min(100, max(1, $request->integer('length', 25)));

            return response()->json([
                'draw' => $request->integer('draw'),
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $query->skip($start)->take($length)->get(),
            ]);
        }

        $query->orderByDesc('tahun')->orderBy('harga_barang', 'asc');

        return response()->json($query->paginate(50));
    }

    /**
     * Menghapus seluruh data barang pada tahun tertentu.
     */
    public function destroyYear(string $tahun)
    {
        abort_unless((int) $tahun >= 1900 && (int) $tahun <= 2100, 404);

        try {
            $deleted = Barang::where('tahun', $tahun)->delete();

            return back()->with('success', "{$deleted} data barang tahun {$tahun} berhasil dihapus.");
        } catch (\Exception $e) {
            Log::error('Error Hapus Barang per Tahun: '.$e->getMessage());

            return back()->with('error', 'Terjadi kesalahan sistem saat menghapus data barang.');
        }
    }

    // Halaman Pencarian Komponen (Mendukung Server-Side DataTables)
    public function CariKomponen(Request $request)
    {
        // 1. Jika Request adalah AJAX (Dari DataTables)
        if ($request->ajax()) {
            $query = Komponen::query(); // Hapus with('korek') jika tidak ditampilkan untuk menghemat query

            // Filter Berdasarkan Dropdown Kode Rekening
            if ($request->filled('kode_rekening')) {
                $query->where('kode_rekening', $request->kode_rekening);
            }

            // Hitung Total Data sebelum pencarian (Wajib untuk DataTables)
            $recordsTotal = $query->count();

            // Filter Pencarian dari Search Box DataTables
            $searchValue = $request->input('search.value');
            if ($searchValue) {
                $query->where(function ($q) use ($searchValue) {
                    $q->where('namakomponen', 'like', '%'.$searchValue.'%')
                        ->orWhere('spek', 'like', '%'.$searchValue.'%')
                        ->orWhere('kode_rekening', 'like', '%'.$searchValue.'%');
                });
            }

            // Hitung Total Data setelah filter pencarian
            $recordsFiltered = $query->count();

            // Fitur Pengurutan (Sorting) dari klik Header Tabel
            $orderColumnIndex = $request->input('order.0.column');
            $orderDirection = $request->input('order.0.dir', 'asc');
            // Pastikan urutan array ini sama persis dengan urutan <th> di HTML
            $columns = ['kode_rekening', 'namakomponen', 'spek', 'satuan', 'harga', 'tahun'];

            if (! is_null($orderColumnIndex) && isset($columns[$orderColumnIndex])) {
                $query->orderBy($columns[$orderColumnIndex], $orderDirection);
            } else {
                $query->orderBy('id', 'desc'); // Default urutan jika tidak diklik
            }

            // Fitur Pagination (Paging limit & offset)
            $start = $request->input('start', 0);
            $length = $request->input('length', 25);
            if ($length > 0) {
                $query->offset($start)->limit($length);
            }

            // Ambil Data
            $data = $query->get();

            // Format Data Array untuk dikembalikan sebagai JSON
            $formattedData = [];
            foreach ($data as $item) {
                $formattedData[] = [
                    'kode_rekening' => $item->kode_rekening,
                    'namakomponen' => $item->namakomponen,
                    'spek' => $item->spek,
                    // Kita bisa menyisipkan tag HTML langsung dari Controller
                    'satuan' => '<span class="bg-gray-100 text-gray-700 px-2 py-1 rounded text-xs font-medium">'.$item->satuan.'</span>',
                    'harga' => 'Rp '.number_format($item->harga, 0, ',', '.'),
                    'tahun' => $item->tahun,
                ];
            }

            // Return JSON sesuai standar format DataTables
            return response()->json([
                'draw' => intval($request->input('draw')),
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $formattedData,
            ]);
        }

        // 2. Jika Request Biasa (Load Halaman Pertama Kali)
        $koreks = Korek::orderBy('kode', 'asc')->get();

        // Perhatikan kita tidak lagi me-load $komponens di sini karena akan di-load via AJAX
        return view('komponen.index', compact('koreks'));
    }

    // Halaman Form Import
    public function createImport()
    {
        $koreks = Korek::orderBy('kode', 'asc')->get();

        return view('komponen.import', compact('koreks'));
    }

    // Proses Import JSON
    public function storeImport(Request $request)
    {
        $request->validate([
            'json_files' => 'required',
            'json_files.*' => 'mimes:json,txt',
            'tahun' => 'required|digits:4',
        ]);

        $count = 0;

        foreach ($request->file('json_files') as $file) {
            // Ambil data JSON dari file
            $jsonContent = file_get_contents($file->getRealPath());
            $data = json_decode($jsonContent, true);

            // Coba ambil kode rekening dari nama file (Format: 5.1.02...._Nama.json)
            $filename = $file->getClientOriginalName();
            preg_match('/^[0-9\.]+/', $filename, $matches);
            $kodeRekeningFile = $matches[0] ?? null;

            // Gunakan kode dari nama file, ATAU dari input form jika tidak terdeteksi
            $kodeRekening = $kodeRekeningFile ?: $request->kode_rekening;

            // Pastikan format JSON sesuai (memiliki array 'data')
            if (isset($data['data']) && is_array($data['data'])) { // [cite: 2]
                foreach ($data['data'] as $item) { // [cite: 2]
                    // Gunakan updateOrCreate untuk menghindari data ganda
                    Komponen::updateOrCreate(
                        [
                            'idkomponen' => $item['idkomponen'], // [cite: 2]
                            'tahun' => $request->tahun,
                        ],
                        [
                            'kode_rekening' => $kodeRekening,
                            'namakomponen' => $item['namakomponen'], // [cite: 2]
                            'spek' => $item['spek'], // [cite: 2]
                            'satuan' => $item['satuan'], // [cite: 2]
                            'harga' => $item['harga'], // [cite: 2]
                        ]
                    );
                    $count++;
                }
            }
        }

        return redirect()->route('komponenrkas.index')->with('success', "$count komponen berhasil di-import!");
    }
}
