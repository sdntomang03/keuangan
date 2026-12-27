<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z">
                    </path>
                </svg>
                Data Belanja
            </h2>
        </div>
    </x-slot>

    <div class="py-12 bg-gray-50 dark:bg-gray-900"
        x-data="{ showSuratLainnyaModal: {{ $errors->any() ? 'true' : 'false' }} }">
        <div class="max-w-screen-2xl mx-auto sm:px-6 lg:px-8">

            {{-- KOTAK FILTER --}}
            <div
                class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-4 mb-6 overflow-x-auto">
                {{-- Sudah diubah items-center dan gap-3 agar lebih rapat --}}
                <form action="{{ route('surat.daftar') }}" method="GET"
                    class="flex flex-row items-center justify-between min-w-max gap-3">

                    {{-- BAGIAN KIRI: Filter (Label & Select) --}}
                    <div class="flex items-center gap-2">
                        <label
                            class="whitespace-nowrap text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Filter:
                        </label>

                        {{-- 1. Dropdown Filter Triwulan Baru --}}
                        <select name="tw" onchange="this.form.submit()"
                            class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-gray-700 dark:text-gray-200 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm text-sm w-32 sm:w-40">
                            <option value="1" {{ $selectedTw=='1' ? 'selected' : '' }}>Triwulan 1</option>
                            <option value="2" {{ $selectedTw=='2' ? 'selected' : '' }}>Triwulan 2</option>
                            <option value="3" {{ $selectedTw=='3' ? 'selected' : '' }}>Triwulan 3</option>
                            <option value="4" {{ $selectedTw=='4' ? 'selected' : '' }}>Triwulan 4</option>
                        </select>

                        {{-- 2. Dropdown Filter Kode Rekening (Bawaan) --}}
                        <select name="kode_rekening" onchange="this.form.submit()"
                            class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-gray-700 dark:text-gray-200 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm text-sm w-48 sm:w-64">
                            <option value="">Semua Rekening</option>
                            @foreach($listKorek as $belanja)
                            <option value="{{ $belanja->korek->id }}" {{ request('kode_rekening')==$belanja->korek->id ?
                                'selected' : '' }}>
                                {{ $belanja->korek->singkat ?? 'Rincian Belanja' }}
                            </option>
                            @endforeach
                        </select>

                        {{-- Tombol Terapkan nempel langsung dengan Filter --}}
                        <button type="submit"
                            class="bg-gray-800 hover:bg-gray-900 text-white px-3 py-2 rounded-lg text-sm font-bold shadow-sm transition">
                            Filter
                        </button>

                        {{-- Tombol Reset --}}
                        @if(request('kode_rekening') || request('tw') != Auth::user()->sekolah->triwulan_aktif)
                        <a href="{{ route('surat.daftar') }}"
                            class="bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 px-3 py-2 rounded-lg text-sm font-bold shadow-sm transition flex items-center justify-center"
                            title="Reset Filter">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </a>
                        @endif
                    </div>

                    {{-- BAGIAN KANAN: Kumpulan Tombol Aksi --}}
                    <div class="flex items-center gap-1.5 shrink-0 pl-3 border-l border-gray-200 dark:border-gray-700">

                        {{-- Tombol Rekap Surat --}}
                        <a href="{{ route('surat.index_semua') }}" target="_blank"
                            class="bg-teal-600 hover:bg-teal-700 text-white px-2.5 py-1.5 rounded-lg text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                </path>
                            </svg>
                            <span class="hidden md:inline whitespace-nowrap">Rekap</span>
                        </a>
                        <div class="flex items-center overflow-hidden rounded-lg shadow-sm">
                            <a href="{{ route('surat.rekap_triwulan', ['format' => 'pdf']) }}" target="_blank"
                                class="bg-orange-600 hover:bg-orange-700 text-white px-2.5 py-1.5 text-xs font-bold transition flex items-center gap-1.5"
                                title="Download Rekap Surat PDF">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                    </path>
                                </svg>
                                <span class="hidden md:inline whitespace-nowrap">PDF</span>
                            </a>
                            <a href="{{ route('surat.rekap_triwulan', ['format' => 'excel']) }}"
                                class="border-l border-orange-400 bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1.5 text-xs font-bold transition flex items-center gap-1.5"
                                title="Download Rekap Surat Excel">
                                <span class="hidden md:inline whitespace-nowrap">Excel</span>
                            </a>
                        </div>

                        {{-- Tombol Download Semua --}}
                        <a href="{{ route('surat.download_normal_zip') }}"
                            onclick="return confirmSuratDaftarAction(event, this, 'Download semua surat?', 'Proses ini akan mendownload seluruh surat pada Anggaran dan Triwulan aktif. Membutuhkan waktu 1-3 menit.', 'question', 'Ya, download')"
                            title="Download Semua PDF Surat (Satu Anggaran)"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1.5 rounded-lg shadow text-xs font-bold flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-3 3m0 0l-3-3m3 3V4"></path>
                            </svg>
                            <span class="hidden md:inline whitespace-nowrap">ZIP</span>
                        </a>

                        {{-- Tombol Reset Nomor --}}
                        @if((int) $selectedTw === (int) $twAktif)
                        <a href="{{ route('surat.regenerate_all') }}"
                            onclick="return confirmSuratDaftarAction(event, this, 'Urutkan ulang semua nomor surat?', 'Tindakan ini tidak dapat dibatalkan.', 'warning', 'Ya, urutkan')"
                            class="bg-orange-500 hover:bg-orange-600 text-white px-2.5 py-1.5 rounded-lg text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                                </path>
                            </svg>
                            <span class="hidden md:inline whitespace-nowrap">Reset No.</span>
                        </a>
                        @endif

                        {{-- Tombol Talangan-NPD --}}
                        <a href="{{ route('surat.daftar_talangan_npd') }}"
                            class="bg-purple-600 hover:bg-purple-700 text-white px-2.5 py-1.5 rounded-lg text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z">
                                </path>
                            </svg>
                            <span class="hidden md:inline whitespace-nowrap">Talangan</span>
                        </a>
                        @if((int) $selectedTw === (int) $twAktif)
                        <button type="button" @click="showSuratLainnyaModal = true"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white px-2.5 py-1.5 rounded-lg text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4"></path>
                            </svg>
                            <span class="whitespace-nowrap">Catat Surat Lainnya</span>
                        </button>
                        @endif

                    </div>
                </form>
            </div>

            @if(session('success') || session('error') || $errors->any())
            <div
                class="mb-6 rounded-xl border p-4 text-sm font-bold {{ session('error') || $errors->any() ? 'border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-200' : 'border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-200' }}">
                @if(session('success'))
                <p>{{ session('success') }}</p>
                @endif
                @if(session('error'))
                <p>{{ session('error') }}</p>
                @endif
                @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
                @endforeach
            </div>
            @endif

            {{-- TABEL DATA BELANJA --}}
            <div
                class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-2xl border border-gray-200 dark:border-gray-700">
                <div class="overflow-x-auto">
                    <table
                        class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm text-gray-700 dark:text-gray-300">
                        <thead
                            class="bg-gray-100 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 uppercase text-[10px] font-bold tracking-widest">
                            <tr>
                                <th class="px-6 py-4 text-left">No</th>
                                <th class="px-6 py-4 text-left">Tanggal</th>
                                <th class="px-6 py-4 text-left">Uraian Belanja</th>
                                <th class="px-6 py-4 text-left">Kode Rekening</th>
                                <th class="px-6 py-4 text-right">Nilai (Rp)</th>
                                <th class="px-6 py-4 text-center">Dokumen Surat</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse($listBelanja as $belanja)

                            <tr class="hover:bg-indigo-50/50 dark:hover:bg-gray-700/50 transition duration-150 group">
                                <td class="px-6 py-4 whitespace-nowrap text-gray-500 dark:text-gray-400 font-mono">{{
                                    $loop->iteration }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-gray-500 dark:text-gray-400 font-mono">
                                    {{ \Carbon\Carbon::parse($belanja->tanggal)->format('d M Y') }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-gray-900 dark:text-gray-100">{{ $belanja->uraian }}</div>
                                    <div class="text-[10px] text-gray-400 dark:text-gray-500">Rekanan: {{
                                        $belanja->rekanan->nama_rekanan
                                        ?? '-' }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                        {{ $belanja->korek->singkat ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right font-black text-gray-900 dark:text-gray-100">
                                    {{ number_format($belanja->subtotal + $belanja->ppn, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    @php
                                    // Ambil data dan ubah ke huruf besar semua agar aman
                                    $singkatanKorek = strtoupper($belanja->korek->singkat ?? '');

                                    // Buat variabel boolean untuk kondisi-kondisi khusus
                                    $isNarasumber = ($singkatanKorek === 'NARASUMBER');
                                    $isTanpaSurat = in_array($singkatanKorek, ['INTERNET', 'TELEPON', 'LISTRIK']);
                                    @endphp

                                    @if($isTanpaSurat)
                                    {{-- KONDISI KHUSUS: Internet, Telepon, Listrik (Tombol Mati / Abu-abu) --}}
                                    <span
                                        class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-200 dark:bg-gray-700 text-gray-500 dark:text-gray-300 border border-gray-300 dark:border-gray-600 rounded-md text-xs font-bold cursor-not-allowed shadow-sm">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636">
                                            </path>
                                        </svg>
                                        Tanpa Surat
                                    </span>

                                    @elseif($isNarasumber)
                                    {{-- Tombol Khusus Ekskul/Narasumber (Biru) --}}
                                    <a href="{{ route('ekskul.manage_details', $belanja->id) }}"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white border border-transparent rounded-md text-xs font-bold transition-all shadow-sm">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z">
                                            </path>
                                        </svg>
                                        Kelola Ekskul
                                    </a>

                                    @elseif($belanja->surats->count() > 0)
                                    {{-- Tombol Surat Sudah Ada (Hijau) --}}
                                    <a href="{{ route('surat.index', \App\Support\HashId::encode($belanja->id)) }}" target="_blank"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white border border-transparent rounded-md text-xs font-bold transition-all shadow-sm">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                            </path>
                                        </svg>
                                        Kelola Surat ({{ $belanja->surats->count() }})
                                    </a>

                                    @else
                                    {{-- Tombol Belum Ada Surat (Oranye) --}}
                                    <a href="{{ route('surat.index', \App\Support\HashId::encode($belanja->id)) }}" target="_blank"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 bg-orange-500 hover:bg-orange-600 text-white border border-transparent rounded-md text-xs font-bold transition-all shadow-sm">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 4v16m8-8H4"></path>
                                        </svg>
                                        Belum Ada Surat
                                    </a>
                                    @endif
                                    <div class="mt-2">
                                        @if($belanja->fotos->isNotEmpty())
                                        <a href="{{ route('belanja.cetak_foto', \App\Support\HashId::encode($belanja->id)) }}" target="_blank"
                                            class="inline-flex items-center gap-1 rounded-md border border-indigo-200 dark:border-indigo-700 bg-indigo-50 dark:bg-indigo-900 px-3 py-1.5 text-xs font-bold text-indigo-700 dark:text-indigo-200 shadow-sm transition-colors hover:bg-indigo-100 dark:hover:bg-indigo-800"
                                            title="Download dokumentasi foto SPJ">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-3 3m0 0l-3-3m3 3V4">
                                                </path>
                                            </svg>
                                            Dokumentasi Foto SPJ
                                        </a>
                                        @else
                                        <span aria-disabled="true" title="Belum ada dokumentasi foto SPJ"
                                            class="inline-flex cursor-not-allowed items-center gap-1 rounded-md border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-700 px-3 py-1.5 text-xs font-bold text-gray-400 dark:text-gray-300">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-3 3m0 0l-3-3m3 3V4">
                                                </path>
                                            </svg>
                                            Dokumentasi Foto SPJ
                                        </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-6 py-16 text-center bg-white dark:bg-gray-800">
                                    <svg class="mx-auto h-12 w-12 text-gray-300 mb-3" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4">
                                        </path>
                                    </svg>
                                    <p class="text-sm font-bold text-gray-500 dark:text-gray-400">Tidak ada data belanja
                                        yang ditemukan.
                                    </p>
                                    @if(request('kode_rekening'))
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Coba pilih kode rekening
                                        lain atau reset
                                        filter.</p>
                                    @endif
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- PAGINASI --}}
                <div class="px-6 py-4 bg-white dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700">
                    {{ $listBelanja->links() }}
                </div>
            </div>

            @if((int) $selectedTw === (int) $twAktif)
            <div x-show="showSuratLainnyaModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto"
                role="dialog" aria-modal="true" aria-labelledby="surat-lainnya-modal-title"
                @keydown.escape.window="showSuratLainnyaModal = false">
                <div class="fixed inset-0 bg-gray-900/60" @click="showSuratLainnyaModal = false"></div>
                <div class="relative flex min-h-full items-center justify-center p-4">
                    <div class="w-full max-w-lg rounded-2xl bg-white dark:bg-gray-800 shadow-2xl" @click.stop>
                        <form action="{{ route('surat.lainnya.store') }}" method="POST">
                            @csrf
                            <div class="border-b border-gray-200 dark:border-gray-700 px-6 py-5">
                                <h3 id="surat-lainnya-modal-title"
                                    class="text-lg font-black text-gray-900 dark:text-gray-100">Catat Surat Lainnya</h3>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Nomor surat diurutkan otomatis berdasarkan tanggal pada TW aktif.
                                </p>
                            </div>
                            <div class="space-y-4 px-6 py-5">
                                <div>
                                    <label for="tanggal_surat_lainnya"
                                        class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Tanggal
                                        Surat</label>
                                    <input id="tanggal_surat_lainnya" type="date" name="tanggal_surat"
                                        value="{{ old('tanggal_surat', now()->format('Y-m-d')) }}" required
                                        class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 text-sm">
                                </div>
                                <div>
                                    <label for="keterangan_surat_lainnya"
                                        class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Keterangan
                                        / Perihal</label>
                                    <input id="keterangan_surat_lainnya" type="text" name="keterangan" maxlength="255"
                                        value="{{ old('keterangan') }}" placeholder="Contoh: Surat Pembatalan Transfer"
                                        required
                                        class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 text-sm">
                                </div>
                            </div>
                            <div class="flex justify-end gap-2 rounded-b-2xl bg-gray-50 dark:bg-gray-900/50 px-6 py-4">
                                <button type="button" @click="showSuratLainnyaModal = false"
                                    class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-4 py-2 text-sm font-bold text-gray-700 dark:text-gray-200">
                                    Batal
                                </button>
                                <button type="submit"
                                    class="rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-sm font-bold text-white shadow-sm">
                                    Simpan Surat
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endif

        </div>
    </div>

    <script>
        function confirmSuratDaftarAction(event, element, title, text, icon, confirmButtonText) {
            event.preventDefault();

            Swal.fire({
                title: title,
                text: text,
                icon: icon,
                showCancelButton: true,
                confirmButtonText: confirmButtonText,
                cancelButtonText: 'Batal',
                confirmButtonColor: icon === 'warning' ? '#ea580c' : '#059669',
                cancelButtonColor: '#64748b',
                reverseButtons: true,
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = element.href;
                }
            });

            return false;
        }
    </script>
</x-app-layout>
