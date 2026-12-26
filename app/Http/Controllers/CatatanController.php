<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatatanRequest;
use App\Models\Anggaran;
use App\Models\Catatan;
use App\Models\CatatanLampiran;
use App\Services\CatatanService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CatatanController extends Controller
{
    protected CatatanService $catatanService;

    public function __construct(CatatanService $catatanService)
    {
        $this->catatanService = $catatanService;
    }

    public function index(Request $request)
    {
        $anggaran = $request->anggaran_data;
        $sekolahId = auth()->user()->sekolah_id;
        if (! $sekolahId) {
            return redirect()->route('sekolah.index')->with('error', 'Akun belum terhubung dengan sekolah.');
        }

        $sekolah = auth()->user()->sekolah;
        $filterTw = (string) $request->input('tw', 'semua');
        $filterAnggaran = (string) $request->input('anggaran', 'semua');
        $request->validate([
            'tw' => ['nullable', Rule::in(['semua', '0', '1', '2', '3', '4'])],
            'anggaran' => [
                'nullable',
                function ($attribute, $value, $fail) use ($sekolahId) {
                    if ($value !== null && $value !== 'semua'
                        && ! Anggaran::query()->where('sekolah_id', $sekolahId)->whereKey($value)->exists()) {
                        $fail('Tahun anggaran yang dipilih tidak tersedia.');
                    }
                },
            ],
        ]);
        $anggarans = Anggaran::query()
            ->where('sekolah_id', $sekolahId)
            ->orderByDesc('tahun')
            ->get();

        $catatans = Catatan::with(['anggaran', 'lampirans'])
            ->where('user_id', auth()->id())
            ->whereHas('anggaran', fn ($query) => $query->where('sekolah_id', $sekolahId))
            ->when($filterAnggaran !== 'semua', fn ($query) => $query->where('anggaran_id', $filterAnggaran))
            ->when($filterTw !== 'semua', fn ($q) => $q->where('tw', $filterTw))
            ->latest()
            ->get();

        return view('catatan.index', compact('catatans', 'anggaran', 'anggarans', 'sekolah', 'filterTw', 'filterAnggaran'));
    }

    public function data(Request $request)
    {
        $sekolahId = auth()->user()->sekolah_id;
        abort_unless($sekolahId, 403);

        $filterTw = (string) $request->input('tw', 'semua');
        $filterAnggaran = (string) $request->input('anggaran', 'semua');

        $baseQuery = Catatan::with(['anggaran', 'lampirans'])
            ->where('user_id', auth()->id())
            ->whereHas('anggaran', fn ($q) => $q->where('sekolah_id', $sekolahId));
        $recordsTotal = (clone $baseQuery)->count();

        $query = (clone $baseQuery)
            ->when($filterAnggaran !== 'semua', fn ($q) => $q->where('anggaran_id', $filterAnggaran))
            ->when($filterTw !== 'semua', fn ($q) => $q->where('tw', $filterTw));

        $search = trim((string) data_get($request->input('search'), 'value', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('catatan', 'like', '%'.$search.'%')
                    ->orWhere('judul', 'like', '%'.$search.'%')
                    ->orWhere('tw', 'like', '%'.$search.'%')
                    ->orWhereHas('anggaran', function ($anggaranQuery) use ($search) {
                        $anggaranQuery->where('singkatan', 'like', '%'.$search.'%')
                            ->orWhere('tahun', 'like', '%'.$search.'%');
                    });
            });
        }

        $recordsFiltered = (clone $query)->count();
        $start = max((int) $request->input('start', 0), 0);
        $length = (int) $request->input('length', 25);
        $length = $length === -1 ? 100000 : max(min($length, 100), 1);

        $columns = ['tw', 'judul', 'anggaran', 'catatan', 'lampiran', 'status', 'created_at'];
        $order = $request->input('order.0', []);
        $orderColumn = (int) ($order['column'] ?? 5);
        $orderDirection = strtolower((string) ($order['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $orderName = $columns[$orderColumn] ?? 'created_at';

        if ($orderName === 'anggaran') {
            $query->join('anggarans', 'anggarans.id', '=', 'catatans.anggaran_id')
                ->orderBy('anggarans.tahun', $orderDirection)
                ->orderBy('anggarans.singkatan', $orderDirection)
                ->select('catatans.*');
        } elseif ($orderName === 'lampiran') {
            $query->orderBy('catatans.created_at', $orderDirection);
        } else {
            $allowed = ['tw', 'judul', 'catatan', 'status', 'created_at'];
            $orderColumnName = in_array($orderName, $allowed, true) ? 'catatans.'.$orderName : 'catatans.created_at';
            if ($orderName === 'status') {
                $orderColumnName = 'catatans.is_tl';
            }
            $query->orderBy($orderColumnName, $orderDirection);
        }

        $rows = $query->skip($start)->take($length)->get();

        $data = $rows->map(function (Catatan $catatan) {
            $lampirans = $catatan->lampirans->map(fn ($lampiran) => [
                'url' => asset('storage/'.$lampiran->file_path),
                'name' => basename($lampiran->file_path),
                'delete_url' => route('catatan.lampiran.destroy', [$catatan, $lampiran]),
            ])->values();

            if ($catatan->file_path) {
                $lampirans->prepend([
                    'url' => asset('storage/'.$catatan->file_path),
                    'name' => basename($catatan->file_path),
                    'delete_url' => route('catatan.lampiran-lama.destroy', $catatan),
                ]);
            }

            $lampiranHtml = $lampirans->isEmpty()
                ? '<span class="text-xs text-gray-400">-</span>'
                : $lampirans->map(function ($lampiran) {
                    $extension = strtolower(pathinfo($lampiran['name'], PATHINFO_EXTENSION));
                    $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true);
                    $icon = $isImage
                        ? '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"></rect><circle cx="8.5" cy="9" r="1.5"></circle><path d="M21 15l-5-5L5 20"></path></svg>'
                        : '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"></path><path d="M14 2v6h6M8 15h8M8 18h5"></path></svg>';

                    return '<a href="'.e($lampiran['url']).'" target="_blank" rel="noopener"
                        title="'.e($lampiran['name']).'"
                        aria-label="Lihat lampiran '.e($lampiran['name']).'"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-gray-200 bg-gray-50 text-blue-600 transition hover:border-blue-200 hover:bg-blue-50">'
                        .$icon.'</a>';
                })->implode(' ');

            $statusHtml = $catatan->is_tl
                ? '<span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">Sudah di-TL</span>'
                : '<span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">Belum di-TL</span>';

            $lampiranJson = htmlspecialchars(json_encode($lampirans, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
            $catatanJson = htmlspecialchars(json_encode([
                'id' => $catatan->id,
                'anggaran_id' => $catatan->anggaran_id,
                'tw' => $catatan->tw,
                'judul' => $catatan->judul,
                'catatan' => $catatan->catatan,
                'is_tl' => (bool) $catatan->is_tl,
                'lampirans' => $lampirans,
            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

            $actionHtml =
                '<div class="flex flex-wrap items-center justify-end gap-1">'
                .'<button type="button" class="rounded-lg px-2 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-50" data-catatan="'.$catatanJson.'" data-lampirans="'.$lampiranJson.'" onclick="openCatatanDetail(this)">Detail</button>'
                .'<form action="'.e(route('catatan.toggle-tl', $catatan)).'" method="POST">'
                .'<input type="hidden" name="_token" value="'.e(csrf_token()).'">'
                .'<input type="hidden" name="_method" value="PATCH">'
                .'<button type="submit" class="rounded-lg px-2 py-1 text-xs font-semibold '.($catatan->is_tl ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700').'">'
                .($catatan->is_tl ? 'Belum di-TL' : 'Sudah di-TL')
                .' </button></form>'
                .'<button type="button" class="rounded-lg px-2 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50" data-catatan="'.$catatanJson.'" data-lampirans="'.$lampiranJson.'" onclick="openCatatanEdit(this)">Edit</button>'
                .'<form action="'.e(route('catatan.destroy', $catatan)).'" method="POST" onsubmit="return confirm(\'Apakah Anda yakin ingin menghapus catatan ini?\');">'
                .'<input type="hidden" name="_token" value="'.e(csrf_token()).'">'
                .'<input type="hidden" name="_method" value="DELETE">'
                .'<button type="submit" class="rounded-lg px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>'
                .'</form></div>';

            $catatanPreview = mb_strlen($catatan->catatan) > 100
                ? mb_substr($catatan->catatan, 0, 100).'...'
                : $catatan->catatan;

            return [
                'tw' => '<span class="inline-flex rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-700">TW '.$catatan->tw.'</span>',
                'judul' => '<p class="font-bold text-gray-900">'.e($catatan->judul).'</p>',
                'anggaran' => '<span class="text-xs font-semibold text-indigo-700">'.e(mb_strtoupper($catatan->anggaran?->singkatan ?? '')).' &middot; '.e($catatan->anggaran?->tahun).'</span>',
                'catatan' => '<p class="whitespace-pre-line break-words text-sm text-gray-700">'.e($catatanPreview).'</p>',
                'lampiran' => $lampiranHtml,
                'status' => $statusHtml,
                'created_at' => optional($catatan->created_at)->translatedFormat('d M Y, H:i'),
                'action' => $actionHtml,
            ];
        });

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function store(CatatanRequest $request)
    {
        $sekolah = auth()->user()->sekolah;
        if (! $sekolah) {
            return back()->with('error', 'Akun belum terhubung dengan sekolah.');
        }

        $anggaran = Anggaran::query()->where('sekolah_id', $sekolah->id)->findOrFail($request->validated('anggaran_id'));

        $twAktif = (int) filter_var($sekolah->triwulan_aktif, FILTER_SANITIZE_NUMBER_INT);

        $this->catatanService->simpanCatatan($request->validated(), $anggaran, $twAktif);

        return back()->with('success', 'Catatan dan lampiran berhasil ditambahkan.');
    }

    public function update(CatatanRequest $request, Catatan $catatan)
    {
        $this->pastikanMilikPengguna($catatan);
        $anggaran = Anggaran::query()
            ->where('sekolah_id', auth()->user()->sekolah_id)
            ->findOrFail($request->validated('anggaran_id'));

        $this->catatanService->perbaruiCatatan($catatan, $request->validated(), $anggaran);

        return back()->with('success', 'Catatan berhasil diperbarui.');
    }

    public function destroy(Catatan $catatan)
    {
        $this->pastikanMilikPengguna($catatan);
        $this->catatanService->hapusCatatan($catatan);

        return back()->with('success', 'Catatan berhasil dihapus.');
    }

    public function destroyLampiran(Catatan $catatan, CatatanLampiran $lampiran)
    {
        $this->pastikanMilikPengguna($catatan);
        abort_unless($lampiran->catatan_id === $catatan->id, 404);

        $this->catatanService->hapusLampiran($lampiran);

        return back()->with('success', 'Lampiran berhasil dihapus.');
    }

    public function destroyLampiranLama(Catatan $catatan)
    {
        $this->pastikanMilikPengguna($catatan);
        abort_unless($catatan->file_path, 404);

        $this->catatanService->hapusLampiranLama($catatan);

        return back()->with('success', 'Lampiran berhasil dihapus.');
    }

    public function toggleTl(Catatan $catatan)
    {
        $this->pastikanMilikPengguna($catatan);
        $this->catatanService->toggleTindakLanjut($catatan);

        $status = $catatan->is_tl ? 'Sudah di-TL' : 'Belum di-TL';

        return back()->with('success', "Status catatan berhasil diubah menjadi: {$status}.");
    }

    private function pastikanMilikPengguna(Catatan $catatan): void
    {
        abort_unless(
            $catatan->user_id === auth()->id()
                && $catatan->anggaran()->where('sekolah_id', auth()->user()->sekolah_id)->exists(),
            403
        );
    }
}
