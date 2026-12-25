<x-app-layout>
    <div class="max-w-screen-2xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-8 pb-5 border-b border-slate-200 dark:border-slate-700">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Pengaturan Admin</p>
            <h1 class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">Tutup Buku Anggaran Triwulan</h1>
            <p class="mt-1 text-sm text-slate-500">Tutup atau buka kembali setiap triwulan per anggaran.</p>
        </div>

        @if(session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-semibold text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        <form method="GET" class="mb-6 flex items-end gap-3">
            <div>
                <label for="tahun" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">Tahun Anggaran</label>
                <select id="tahun" name="tahun" class="rounded-lg border-slate-300 text-sm dark:bg-slate-900 dark:border-slate-700">
                    <option value="">Semua Tahun</option>
                    @foreach($tahunList as $tahunItem)
                        <option value="{{ $tahunItem }}" @selected((int) $tahun === (int) $tahunItem)>{{ $tahunItem }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-indigo-700">
                Tampilkan
            </button>
        </form>

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                <thead class="bg-slate-50 dark:bg-slate-900/50">
                    <tr>
                        <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Sekolah</th>
                        <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Anggaran</th>
                        @for($triwulan = 1; $triwulan <= 4; $triwulan++)
                            <th class="px-4 py-4 text-center text-xs font-bold uppercase tracking-wider text-slate-500">TW {{ $triwulan }}</th>
                        @endfor
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($anggarans as $anggaran)
                        @php
                            $statusByTw = $anggaran->tutupBukus->keyBy('triwulan');
                        @endphp
                        <tr>
                            <td class="px-5 py-4 text-sm font-semibold text-slate-800 dark:text-slate-200">
                                {{ $anggaran->sekolah?->nama_sekolah ?? '-' }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $anggaran->nama_anggaran }}</div>
                                <div class="text-xs text-slate-500">{{ strtoupper($anggaran->singkatan) }} · {{ $anggaran->tahun }}</div>
                            </td>
                            @for($triwulan = 1; $triwulan <= 4; $triwulan++)
                                @php $status = $statusByTw->get($triwulan); $closed = (bool) ($status?->is_closed); @endphp
                                <td class="px-4 py-4 text-center">
                                    @if($closed)
                                        @role('admin')
                                            <form class="reopen-book-form" data-triwulan="{{ $triwulan }}" method="POST" action="{{ route('admin.anggaran.triwulan.buka', [$anggaran, $triwulan]) }}">
                                                @csrf
                                                <span class="mb-2 inline-block rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-700">Tutup</span>
                                                <button type="submit" class="block w-full rounded-lg border border-emerald-300 bg-white px-2 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-50">
                                                    Buka Kembali
                                                </button>
                                            </form>
                                        @else
                                            <span class="inline-block rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-700">Tutup</span>
                                        @endrole
                                    @else
                                        @php
                                            $closeRoute = auth()->user()->hasRole('admin')
                                                ? route('admin.anggaran.triwulan.tutup', [$anggaran, $triwulan])
                                                : route('tutup-buku.close', [$anggaran, $triwulan]);
                                        @endphp
                                        <form class="close-book-form" data-triwulan="{{ $triwulan }}" method="POST" action="{{ $closeRoute }}">
                                            @csrf
                                            <span class="mb-2 inline-block rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-700">Buka</span>
                                            <button type="submit" class="block w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                                Tutup Buku
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            @endfor
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Tidak ada data anggaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.close-book-form').forEach((form) => {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    const triwulan = form.dataset.triwulan;

                    Swal.fire({
                        title: `Tutup Buku Triwulan ${triwulan}?`,
                        text: 'Setelah ditutup, perubahan belanja dan BKU pada triwulan ini tidak dapat dilakukan.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Tutup Buku',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#4f46e5',
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });

            document.querySelectorAll('.reopen-book-form').forEach((form) => {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    const triwulan = form.dataset.triwulan;

                    Swal.fire({
                        title: `Buka Kembali Triwulan ${triwulan}?`,
                        text: 'Perubahan belanja dan BKU pada triwulan ini akan dapat dilakukan kembali.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Buka Kembali',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#059669',
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });
        });
    </script>
</x-app-layout>
