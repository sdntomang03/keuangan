<x-app-layout>
    <x-slot name="header">
        <div class="mb-8 flex flex-col gap-5 2xl:flex-row 2xl:items-end 2xl:justify-between">
            {{-- BAGIAN KIRI: JUDUL --}}
            <div>
                <h2 class="text-3xl font-black text-gray-900 dark:text-gray-100 tracking-tight uppercase">
                    {{ __('Manajemen Belanja') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Kelola data transaksi, rincian komponen, dan laporan pajak dalam satu dasbor.
                </p>
            </div>

            {{-- BAGIAN KANAN: FILTER & TOMBOL AKSI --}}
            <div class="flex flex-col gap-3 w-full 2xl:w-auto">
                <form method="GET" action="{{ route('belanja.index') }}"
                    class="flex flex-wrap items-end gap-2 rounded-2xl border border-gray-200 bg-white p-2 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <label class="flex min-w-[140px] flex-1 flex-col gap-1 px-1 sm:flex-none">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Triwulan</span>
                        <select name="tw"
                            class="h-10 w-full rounded-lg border-gray-200 bg-gray-50 py-0 text-xs font-semibold text-gray-700 shadow-none focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 sm:w-36"
                            onchange="this.form.submit()">
                            <option value="semua" {{ $selectedTw=='semua' ? 'selected' : '' }}>Semua Triwulan</option>
                            @for ($tw = 1; $tw <= 4; $tw++)
                            <option value="{{ $tw }}" {{ (int) $selectedTw === $tw ? 'selected' : '' }}>Triwulan {{ $tw }}</option>
                            @endfor
                        </select>
                    </label>

                    <label class="flex min-w-[150px] flex-1 flex-col gap-1 px-1 sm:flex-none">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Status</span>
                        <select name="status"
                            class="h-10 w-full rounded-lg border-gray-200 bg-gray-50 py-0 text-xs font-semibold text-gray-700 shadow-none focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 sm:w-40"
                            onchange="this.form.submit()" aria-label="Filter status posting">
                            <option value="semua" {{ $selectedStatus === 'semua' ? 'selected' : '' }}>Keseluruhan</option>
                            <option value="posted" {{ $selectedStatus === 'posted' ? 'selected' : '' }}>Posted</option>
                            <option value="draft" {{ $selectedStatus === 'draft' ? 'selected' : '' }}>Belum Posted</option>
                        </select>
                    </label>

                    <label class="flex min-w-[180px] flex-[1.4] flex-col gap-1 px-1 sm:flex-none">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Kode Rekening</span>
                        <select name="kode_rekening"
                            class="h-10 w-full rounded-lg border-gray-200 bg-gray-50 py-0 text-xs font-semibold text-gray-700 shadow-none focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 sm:w-52"
                            onchange="this.form.submit()" aria-label="Filter kode rekening">
                            <option value="semua" {{ $selectedKodeRekening === 'semua' ? 'selected' : '' }}>Semua Kode Rekening</option>
                            @foreach ($kodeRekenings as $rekening)
                            <option value="{{ $rekening->id }}" {{ (string) $selectedKodeRekening === (string) $rekening->id ? 'selected' : '' }}>
                                {{ $rekening->kode }} - {{ $rekening->uraian_singkat }}
                            </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="flex min-w-[180px] flex-[1.4] flex-col gap-1 px-1 sm:flex-none">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Rekanan</span>
                        <select name="rekanan"
                            class="h-10 w-full rounded-lg border-gray-200 bg-gray-50 py-0 text-xs font-semibold text-gray-700 shadow-none focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 sm:w-52"
                            onchange="this.form.submit()" aria-label="Filter rekanan">
                            <option value="semua" {{ $selectedRekanan === 'semua' ? 'selected' : '' }}>Semua Rekanan</option>
                            @foreach ($rekanans as $rekanan)
                            <option value="{{ $rekanan->id }}" {{ (string) $selectedRekanan === (string) $rekanan->id ? 'selected' : '' }}>
                                {{ $rekanan->nama_rekanan }}
                            </option>
                            @endforeach
                        </select>
                    </label>

                    @if(request()->filled('tw') || request()->filled('status') || request()->filled('kode_rekening') || request()->filled('rekanan'))
                    <a href="{{ route('belanja.index') }}" title="Reset semua filter"
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-gray-200 text-gray-500 hover:border-gray-300 hover:bg-gray-50 hover:text-gray-700 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                        aria-label="Reset semua filter">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </a>
                    @endif
                </form>

                <div class="flex items-center justify-end gap-2">
                    <a href="{{ route('belanja.export') }}"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 text-xs font-bold text-emerald-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300"
                        title="Download laporan belanja">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 3v12m0 0l-4-4m4 4l4-4M5 21h14" />
                        </svg>
                        Download
                    </a>
                    <a href="{{ route('belanja.create') }}"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 text-xs font-bold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-700 hover:shadow-md"
                        title="Tambah transaksi belanja">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14M5 12h14" />
                        </svg>
                        Tambah
                    </a>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-12" x-data="{
            receiptModalOpen: @js((bool) ($errors->has('no_bukti') && old('belanja_id'))),
            receiptId: @js(old('belanja_id', '')),
            receiptNumber: @js(old('no_bukti', '')),
            openReceiptModal(id, number) {
                this.receiptId = id;
                this.receiptNumber = number;
                this.receiptModalOpen = true;
            }
        }">
        <div class="max-w-screen-2xl mx-auto sm:px-6 lg:px-8">
            @if (session('success') || session('error'))
            <div x-data="{ show: true }" x-show="show"
                x-init="setTimeout(() => show = false, 5000)"
                x-transition.opacity.duration.300ms
                class="mb-5 flex items-start justify-between gap-4 rounded-xl border p-4 text-sm font-medium {{ session('success') ? 'border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-200' : 'border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-950/40 text-red-800 dark:text-red-200' }}"
                role="status">
                <span>{{ session('success') ?? session('error') }}</span>
                <button type="button" @click="show = false"
                    class="shrink-0 rounded-md p-1 opacity-70 transition hover:bg-black/5 hover:opacity-100 dark:hover:bg-white/10"
                    aria-label="Tutup pemberitahuan">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            @endif

            <div
                class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg border border-gray-200 dark:border-gray-700">
                <div class="p-6">

                    <div class="overflow-x-auto rounded-lg">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-800 dark:bg-gray-900">
                                <tr>
                                    <th
                                        class="px-4 py-3 text-left text-[10px] font-bold text-gray-300 uppercase tracking-widest">
                                        No</th>
                                    <th
                                        class="px-4 py-3 text-left text-[10px] font-bold text-gray-300 uppercase tracking-widest">
                                        Info Transaksi</th>
                                    <th
                                        class="px-4 py-3 text-right text-[10px] font-bold text-gray-300 uppercase tracking-widest">
                                        Sub Total</th>
                                    <th
                                        class="px-4 py-3 text-right text-[10px] font-bold text-blue-400 uppercase tracking-widest">
                                        PPN</th>
                                    <th
                                        class="px-4 py-3 text-right text-[10px] font-bold text-red-400 uppercase tracking-widest">
                                        PPh</th>
                                    <th
                                        class="px-4 py-3 text-right text-[10px] font-bold text-green-400 uppercase tracking-widest">
                                        Nilai SPJ</th>
                                    <th
                                        class="px-4 py-3 text-center text-[10px] font-bold text-gray-300 uppercase tracking-widest">
                                        Opsi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-100 dark:divide-gray-700">
                                @forelse($belanjas as $belanja)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                    <td class="px-4 py-4 text-sm font-bold text-gray-900 dark:text-gray-100">{{
                                        $loop->iteration }}</td>
                                    <td class="px-4 py-4" x-data="{ expanded: false }">
                                        <div class="flex flex-col space-y-1">
                                            <div class="flex justify-between items-start mb-1">
                                                <div>
                                                    <div class="text-sm font-bold text-gray-900 dark:text-gray-100">{{
                                                        $belanja->no_bukti }}</div>
                                                    <div class="text-[10px] text-gray-500 dark:text-gray-400 uppercase">{{
                                                        \Carbon\Carbon::parse($belanja->tanggal)->translatedFormat('d F
                                                        Y') }}</div>
                                                </div>
                                                <span
                                                    class="px-2 py-0.5 bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 rounded-md text-[9px] font-black italic uppercase">{{
                                                    $belanja->status }}</span>
                                            </div>

                                            <div class="space-y-0.5">
                                                <div class="text-[11px] text-indigo-600 dark:text-indigo-400 font-bold uppercase">{{
                                                    $belanja->rekanan->nama_rekanan ?? 'Internal' }}</div>
                                                <div class="text-[11px] text-gray-700 dark:text-gray-300 leading-relaxed">{{
                                                    $belanja->uraian ?? '-' }}</div>
                                            </div>

                                            <button @click="expanded = !expanded"
                                                class="flex items-center text-[10px] font-bold text-gray-400 dark:text-gray-500 hover:text-indigo-500 mt-1 focus:outline-none">
                                                <svg class="w-3 h-3 mr-1 transition-transform duration-300"
                                                    :class="expanded ? 'rotate-180' : ''" fill="none"
                                                    stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                                </svg>
                                                <span
                                                    x-text="expanded ? 'Sembunyikan Detail' : 'Lihat Detail Akun & Kegiatan'"></span>
                                            </button>

                                            <div x-show="expanded" x-collapse x-cloak>
                                                <div
                                                    class="mt-2 p-3 bg-gray-50 dark:bg-slate-800/50 border-l-4 border-indigo-500 rounded-r-xl space-y-3 shadow-inner">

                                                    <div>
                                                        <span
                                                            class="block text-[9px] font-black text-indigo-400 uppercase tracking-widest mb-1">Kode
                                                            Rekening</span>
                                                        @php
                                                        $korek = \DB::table('koreks')->where('id',
                                                        $belanja->kodeakun)->first();
                                                        @endphp
                                                        <div class="flex flex-col">
                                                            <span
                                                                class="text-[10px] font-medium text-gray-600 dark:text-gray-300 uppercase">{{
                                                                $korek->ket ?? 'Nama Rekening Tidak Ditemukan' }}</span>
                                                        </div>
                                                    </div>

                                                    <div>
                                                        <span
                                                            class="block text-[9px] font-black text-emerald-500 uppercase tracking-widest mb-1">Kegiatan
                                                            (IDBL: {{ $belanja->idbl }})</span>
                                                        <p
                                                            class="text-[11px] font-bold text-gray-800 dark:text-gray-200 leading-tight uppercase">
                                                            @php
                                                            $kegiatan = \DB::table('kegiatans')->where('idbl',
                                                            $belanja->idbl)->first();
                                                            @endphp
                                                            {{ $kegiatan->namagiat ?? 'Data Kegiatan Tidak Ditemukan' }}
                                                        </p>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td
                                        class="px-4 py-4 text-right text-sm text-gray-700 dark:text-gray-300 font-medium">
                                        {{ number_format($belanja->subtotal, 0, ',', '.') }}
                                    </td>

                                    <td class="px-4 py-4 text-right text-sm text-blue-600 dark:text-blue-400 font-bold">
                                        {{ $belanja->ppn > 0 ? number_format($belanja->ppn, 0, ',', '.') : '-' }}
                                    </td>

                                    <td class="px-4 py-4 text-right text-sm text-red-600 dark:text-red-400 font-bold">
                                        {{ $belanja->pph > 0 ? number_format($belanja->pph, 0, ',', '.') : '-' }}
                                    </td>

                                    <td class="px-4 py-4 text-right">
                                        <span class="text-sm font-black text-gray-900 dark:text-white">
                                            Rp {{ number_format($belanja->subtotal + $belanja->ppn, 0, ',', '.') }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-4 text-center">
                                        <div class="flex justify-center items-center space-x-3">
                                            <a href="{{ route('belanja.show', \App\Support\HashId::encode($belanja->id)) }}"
                                                class="text-gray-400 dark:text-gray-500 hover:text-blue-600 transition-colors"
                                                title="Lihat Detail">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </a>
                                            @if($belanja->status === 'posted' && (int) $belanja->tw === (int) $twAktif)
                                            <button type="button"
                                                @click="openReceiptModal(@js($belanja->id), @js($belanja->no_bukti))"
                                                class="text-gray-400 dark:text-gray-500 hover:text-blue-600 transition-colors"
                                                title="Ubah Nomor Bukti" aria-label="Ubah Nomor Bukti">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>
                                            @else
                                            <a href="{{ route('belanja.edit', \App\Support\HashId::encode($belanja->id)) }}"
                                                class="text-gray-400 dark:text-gray-500 hover:text-blue-600 transition-colors"
                                                title="Edit Transaksi">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </a>
                                            @endif

                                            @if($belanja->status == 'posted')
                                            <a href="{{ route('surat.index', \App\Support\HashId::encode($belanja->id)) }}" title="Cetak Surat"
                                                class="text-gray-400 dark:text-gray-500 hover:text-blue-600 transition-colors"
                                                target="_blank">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                                </svg>
                                            </a>

                                            @if ($belanja->korek->singkat === 'NARASUMBER')

                                            {{-- TOMBOL KELOLA JURNAL KEGIATAN --}}
                                            <a href="{{ route('ekskul.manage_details', $belanja->id) }}"
                                                title="Input Jurnal & Foto Kegiatan"
                                                class="text-gray-400 dark:text-gray-500 hover:text-indigo-600 transition-colors mr-2">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                                </svg>
                                            </a>
                                            @else
                                            {{-- TOMBOL SURAT STANDAR (Original) --}}
                                            <a href="{{ route('surat.index', \App\Support\HashId::encode($belanja->id)) }}"
                                                title="Input & Kelola Surat"
                                                class="text-gray-400 dark:text-gray-500 hover:text-blue-600 transition-colors mr-2">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                            </a>
                                            @endif
                                            @endif

                                            @if($belanja->status == 'draft')
                                            <form action="{{ route('belanja.duplicate', $belanja->id) }}" method="POST"
                                                class="inline-block"
                                                onsubmit="return confirm('Apakah Anda yakin ingin menduplikat transaksi ini?');">
                                                @csrf
                                                <button type="submit" class="text-gray-400 dark:text-gray-500 hover:text-blue-600 ml-2"
                                                    title="Duplikat Transaksi">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                                        viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                    </svg>
                                                </button>
                                            </form>

                                            <form action="{{ route('belanja.destroy', $belanja->id) }}" method="POST"
                                                id="delete-form-{{ $belanja->id }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" onclick="confirmDelete('{{ $belanja->id }}')"
                                                    class="text-gray-400 dark:text-gray-500 hover:text-red-600 transition-colors">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                                                        viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </form>
                                            @endif

                                            @if($belanja->status == 'draft')
                                            <form action="{{ route('belanja.post', $belanja->id) }}" method="POST"
                                                class="inline-block"
                                                onsubmit="return confirmPostingBelanja(event, this)">
                                                @csrf
                                                <button type="submit"
                                                    class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold py-1.5 px-3 rounded-lg shadow-sm transition-all duration-200 active:scale-95">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8">
                                                        </path>
                                                    </svg>
                                                    Posting
                                                </button>
                                            </form>
                                            @else
                                            <div
                                                class="inline-flex items-center gap-1.5 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 px-3 py-1.5 rounded-lg border border-emerald-100 dark:border-emerald-900 text-[11px] font-bold">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="3" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                                Posted
                                            </div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center">
                                        <div class="flex flex-col items-center">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 text-gray-300 dark:text-gray-600 mb-3"
                                                fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                            </svg>
                                            <span class="text-gray-500 dark:text-gray-400 text-sm">Belum ada data transaksi yang
                                                dicatat.</span>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900">
                        {{ $belanjas->links() }}
                    </div>
                </div>
            </div>

            <div x-show="receiptModalOpen" x-cloak @keydown.escape.window="receiptModalOpen = false"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4"
                @click.self="receiptModalOpen = false">
                <div x-show="receiptModalOpen" x-transition class="w-full max-w-md rounded-2xl bg-white dark:bg-gray-800 p-6 shadow-2xl border border-transparent dark:border-gray-700">
                    <div class="mb-5 flex items-start justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Ubah Nomor Bukti</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Transaksi sudah diposting. Hanya nomor bukti yang
                                dapat diubah.</p>
                        </div>
                        <button type="button" @click="receiptModalOpen = false"
                            class="rounded-lg p-1 text-gray-400 dark:text-gray-500 transition hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-700 dark:hover:text-gray-200"
                            aria-label="Tutup modal">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <form method="POST"
                        :action="'{{ route('belanja.update-no-bukti', ['id' => '__ID__']) }}'.replace('__ID__', receiptId)"
                        class="space-y-5">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="belanja_id" :value="receiptId">
                        <div>
                            <label for="posted-no-bukti" class="mb-1.5 block text-sm font-semibold text-gray-700 dark:text-gray-300">Nomor
                                Bukti</label>
                            <input id="posted-no-bukti" type="text" name="no_bukti" x-model="receiptNumber"
                                value="{{ old('no_bukti') }}" required
                                class="w-full rounded-xl border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('no_bukti')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button type="button" @click="receiptModalOpen = false"
                                class="rounded-xl border border-gray-300 dark:border-gray-600 px-4 py-2.5 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                                Batal
                            </button>
                            <button type="submit"
                                class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                                Simpan Nomor Bukti
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <script>
        async function confirmPostingBelanja(event, form) {
            event.preventDefault();

            const result = await Swal.fire({
                title: 'Posting Belanja ke BKU?',
                text: 'Data tidak akan bisa diedit setelah diposting.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Posting',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#059669',
                cancelButtonColor: '#6b7280',
                reverseButtons: true
            });

            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memposting...',
                    text: 'Sedang mencatat belanja ke BKU',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });
                form.submit();
            }

            return false;
        }

        function confirmDelete(id) {
        Swal.fire({
            title: 'Hapus Transaksi?',
            text: "Data rincian belanja ini akan dihapus secara permanen!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626', // Warna merah (red-600)
            cancelButtonColor: '#6b7280',  // Warna abu-abu (gray-500)
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true, // Tombol batal di kiri, hapus di kanan
            customClass: {
                popup: 'rounded-3xl',
                confirmButton: 'rounded-xl px-6 py-3 font-bold',
                cancelButton: 'rounded-xl px-6 py-3 font-bold'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Tampilkan loading saat proses hapus
                Swal.fire({
                    title: 'Memproses...',
                    text: 'Sedang menghapus data',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading()
                    }
                });
                // Submit form
                document.getElementById('delete-form-' + id).submit();
            }
        })
    }
    </script>
</x-app-layout>
