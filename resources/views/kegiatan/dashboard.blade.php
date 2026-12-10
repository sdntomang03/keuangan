<x-manual-layout>
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white uppercase tracking-tight">Dashboard
                    Perencanaan
                </h1>
                <p class="text-slate-500 text-sm mt-1">Ringkasan data perencanaan keuangan SDN Tomang 03 Pagi.</p>
            </div>
            <a href="{{ route('rencana.komponen') }}"
                class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                Lihat Komponen
            </a>
        </div>

        @if (session('success'))
        <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
        @endif
        @if ($errors->any())
        <div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800">
            {{ $errors->first() }}
        </div>
        @endif

        <form action="{{ route('rencana.tahun_aktif') }}" method="POST"
            class="mb-8 flex flex-col gap-4 rounded-2xl border border-indigo-200 bg-white p-5 shadow-sm dark:border-indigo-800 dark:bg-slate-800 sm:flex-row sm:items-end">
            @csrf
            <div class="flex-1">
                <label for="tahun" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-200">
                    Tahun aktif untuk perencanaan
                </label>
                <select id="tahun" name="tahun" required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900">
                    <option value="">Pilih tahun anggaran</option>
                    @foreach ($tahunTersedia as $tahun)
                    <option value="{{ $tahun }}" {{ (int) $tahunPerencanaan===(int) $tahun ? 'selected' : '' }}>
                        Tahun Anggaran {{ $tahun }}
                    </option>
                    @endforeach
                </select>
                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                    Pilihan ini membatasi perencanaan berdasarkan tahun dan sekolah, bukan berdasarkan sumber dana.
                </p>
            </div>
            <button type="submit" @disabled($tahunTersedia->isEmpty())
                class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-indigo-700
                disabled:cursor-not-allowed disabled:opacity-50">
                Terapkan Anggaran
            </button>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div
                class="bg-white dark:bg-slate-800 rounded-2xl p-6 border border-slate-200 dark:border-slate-700 shadow-sm relative overflow-hidden">
                <div class="absolute -right-6 -top-6 bg-emerald-50 dark:bg-emerald-500/10 p-8 rounded-full">
                    <svg class="w-12 h-12 text-emerald-500 opacity-50" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                        </path>
                    </svg>
                </div>
                <div class="relative z-10">
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Total Plafon Anggaran</p>
                    <h3 class="text-3xl font-black text-slate-800 dark:text-white">Rp {{ number_format($totalAnggaran,
                        0, ',', '.') }}</h3>
                </div>
            </div>

            <div
                class="bg-white dark:bg-slate-800 rounded-2xl p-6 border border-slate-200 dark:border-slate-700 shadow-sm relative overflow-hidden">
                <div class="absolute -right-6 -top-6 bg-indigo-50 dark:bg-indigo-500/10 p-8 rounded-full">
                    <svg class="w-12 h-12 text-indigo-500 opacity-50" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2">
                        </path>
                    </svg>
                </div>
                <div class="relative z-10">
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Jumlah Kegiatan</p>
                    <h3 class="text-3xl font-black text-slate-800 dark:text-white">{{ $totalKegiatan }} <span
                            class="text-sm font-medium text-slate-400">Draft</span></h3>
                </div>
            </div>

            <div
                class="bg-white dark:bg-slate-800 rounded-2xl p-6 border border-slate-200 dark:border-slate-700 shadow-sm relative overflow-hidden">
                <div class="absolute -right-6 -top-6 bg-amber-50 dark:bg-amber-500/10 p-8 rounded-full">
                    <svg class="w-12 h-12 text-amber-500 opacity-50" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10">
                        </path>
                    </svg>
                </div>
                <div class="relative z-10">
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Sumber Dana Tersedia</p>
                    <h3 class="text-3xl font-black text-slate-800 dark:text-white">{{ $totalSumberDana }} <span
                            class="text-sm font-medium text-slate-400">Tahun</span></h3>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

            <div
                class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden">
                <div
                    class="p-5 border-b border-slate-200 dark:border-slate-700 flex justify-between items-center bg-slate-50 dark:bg-slate-800/50">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-white uppercase">Rekapitulasi per Sumber Dana
                    </h3>
                    <a href="{{ route('rencana.laporan.index') }}"
                        class="text-xs font-bold text-indigo-600 hover:text-indigo-700">Lihat Laporan &rarr;</a>
                </div>
                <div class="p-0">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                        <thead class="bg-slate-50 dark:bg-slate-800">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 uppercase">Sumber Dana &
                                    Tahun</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-slate-500 uppercase">Total Plafon
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                            @forelse($rekapPerSumberDana as $rekap)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-slate-800 dark:text-white">{{ $rekap->nama }}
                                    </div>
                                    <div class="text-xs text-slate-500">Tahun Anggaran {{ $rekap->tahun }}</div>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="text-sm font-bold text-emerald-600">Rp {{ number_format($rekap->total,
                                        0, ',', '.') }}</div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="2" class="px-5 py-8 text-center text-sm text-slate-500 italic">Belum ada
                                    serapan anggaran tersimpan.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div
                class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden">
                <div
                    class="p-5 border-b border-slate-200 dark:border-slate-700 flex justify-between items-center bg-slate-50 dark:bg-slate-800/50">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-white uppercase">Aktivitas Perencanaan
                        Terakhir</h3>
                    <a href="{{ route('rencana.kegiatan.index') }}"
                        class="text-xs font-bold text-indigo-600 hover:text-indigo-700">Semua Kegiatan &rarr;</a>
                </div>
                <div class="p-0">
                    <ul class="divide-y divide-slate-200 dark:divide-slate-700">
                        @forelse($kegiatanTerbaru as $kgt)
                        <li class="p-5 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                            <div class="flex items-center justify-between">
                                <div class="flex-1 min-w-0 pr-4">
                                    <p class="text-sm font-bold text-indigo-700 truncate">
                                        {{ $kgt->id_kegiatan }}
                                    </p>
                                    <p class="text-sm font-bold text-slate-800 dark:text-white mt-1 line-clamp-1">
                                        {{ $kgt->program->nama_program ?? 'Program tidak diketahui' }}
                                    </p>
                                    <p class="text-xs text-slate-500 mt-1">
                                        {{ $kgt->sumberDana->nama ?? '-' }} ({{ $kgt->sumberDana->tahun ?? '-' }})
                                    </p>
                                </div>
                                <div class="flex-shrink-0 text-right">
                                    <p class="text-[11px] font-medium text-slate-400">{{
                                        $kgt->updated_at->diffForHumans() }}</p>
                                    <a href="{{ route('rencana.kegiatan.tambah_komponen', $kgt->id) }}"
                                        class="inline-block mt-2 px-3 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-600 text-xs font-bold rounded-md transition-colors">
                                        Isi Rincian
                                    </a>
                                </div>
                            </div>
                        </li>
                        @empty
                        <li class="p-8 text-center text-sm text-slate-500 italic">Belum ada kegiatan yang dibuat.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

        </div>
    </div>
</x-manual-layout>
