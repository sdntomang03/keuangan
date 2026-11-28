<?php

namespace App\Http\Controllers;

use App\Exports\PersediaanExport;
use App\Models\Belanja;
use App\Models\BelanjaRinci;
use App\Models\Sekolah;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class PersediaanController extends Controller
{
    public function index(Request $request)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->route('sekolah.index');
        }

        $sekolah = Sekolah::find(auth()->user()->sekolah_id);
        $triwulanAktif = (int) filter_var($sekolah->triwulan_aktif, FILTER_SANITIZE_NUMBER_INT);

        // Tangkap input (filterKorek sekarang akan berbentuk array)
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $filterKorek = $request->get('korek'); // Ini akan menangkap array
        $search = $request->get('search');

        $items = $this->persediaanQuery($anggaran->id, $startDate, $endDate, $filterKorek, $search)
            ->with(['belanja.korek'])
            ->latest()
            ->paginate(25);
        $totalNilai = $this->persediaanQuery($anggaran->id, $startDate, $endDate, $filterKorek, $search)
            ->sum('total_bruto');

        // Ambil daftar unik kode rekening untuk dropdown
        $listKorek = Belanja::where('anggaran_id', $anggaran->id)
            ->where('status', 'posted')
            ->whereNotNull('kodeakun')
            ->select('kodeakun')
            ->distinct()
            ->with('korek')
            ->get();

        return view('persediaan.index', compact('items', 'totalNilai', 'startDate', 'endDate', 'search', 'triwulanAktif', 'listKorek', 'filterKorek'));
    }

    public function export(Request $request)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->route('sekolah.index');
        }

        $filters = $request->validate([
            'mode' => 'required|in:keseluruhan,per_belanja',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'korek' => 'nullable|array',
            'korek.*' => 'string|max:50',
            'search' => 'nullable|string|max:255',
        ]);
        $query = $this->persediaanQuery(
            $anggaran->id,
            $filters['start_date'] ?? null,
            $filters['end_date'] ?? null,
            $filters['korek'] ?? [],
            $filters['search'] ?? null,
        );

        if ($filters['mode'] === 'keseluruhan') {
            $query->join('belanjas as persediaan_belanjas', 'persediaan_belanjas.id', '=', 'belanja_rincis.belanja_id')
                ->leftJoin('koreks as persediaan_koreks', 'persediaan_koreks.id', '=', 'persediaan_belanjas.kodeakun')
                ->select([
                    'persediaan_koreks.kode as kode_rekening',
                    'persediaan_koreks.uraian_singkat as uraian_rekening',
                    'belanja_rincis.namakomponen',
                    'belanja_rincis.spek',
                ])
                ->selectRaw('SUM(belanja_rincis.volume) as total_volume')
                ->selectRaw('CASE WHEN SUM(belanja_rincis.volume) = 0 THEN 0 ELSE 1.0 * SUM(belanja_rincis.total_bruto) / SUM(belanja_rincis.volume) END as harga_rata_rata')
                ->selectRaw('SUM(belanja_rincis.total_bruto) as total_bruto')
                ->groupBy(
                    'persediaan_koreks.kode',
                    'persediaan_koreks.uraian_singkat',
                    'belanja_rincis.namakomponen',
                    'belanja_rincis.spek'
                )
                ->orderBy('persediaan_koreks.kode')
                ->orderBy('belanja_rincis.namakomponen');
        } else {
            $query->with(['belanja.korek'])
                ->orderBy('belanja_id')
                ->orderBy('belanja_rincis.id');
        }

        $mode = $filters['mode'];
        $namaFile = $mode === 'keseluruhan'
            ? 'laporan-persediaan-keseluruhan.xlsx'
            : 'laporan-persediaan-per-belanja.xlsx';

        return Excel::download(new PersediaanExport($query, $mode), $namaFile);
    }

    private function persediaanQuery(int $anggaranId, ?string $startDate, ?string $endDate, $filterKorek, ?string $search)
    {
        return BelanjaRinci::query()
            ->whereHas('belanja', function ($query) use ($anggaranId, $startDate, $endDate, $filterKorek) {
                $query->where('anggaran_id', $anggaranId)
                    ->where('status', 'posted')
                    ->when($startDate, fn ($query) => $query->whereDate('tanggal', '>=', $startDate))
                    ->when($endDate, fn ($query) => $query->whereDate('tanggal', '<=', $endDate))
                    ->when(! empty($filterKorek), fn ($query) => $query->whereIn('kodeakun', $filterKorek));
            })
            ->when($search, fn ($query) => $query->where('namakomponen', 'like', '%'.$search.'%'));
    }
}
