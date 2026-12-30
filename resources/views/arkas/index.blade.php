<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Data RKAS & Rincian Bulanan') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-screen-2xl mx-auto sm:px-6 lg:px-8">
            <form action="{{ route('arkas.index') }}" method="GET"
                class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-5 mb-6">
                <label for="kegiatan_id" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-2">
                    Pilih Kegiatan
                </label>
                <div class="flex flex-col sm:flex-row gap-3">
                    <select id="kegiatan_id" name="kegiatan_id" required
                        class="w-full sm:max-w-2xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 rounded-md shadow-sm text-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="">-- Pilih kegiatan untuk menampilkan komponen --</option>
                        @foreach($kegiatanList as $kegiatan)
                            <option value="{{ $kegiatan->idbl }}"
                                @selected((string) $kegiatanId === (string) $kegiatan->idbl)>
                                {{ $kegiatan->namagiat }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" @disabled($kegiatanList->isEmpty())
                        class="px-5 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 text-white text-sm font-bold rounded-md">
                        Tampilkan Komponen
                    </button>
                </div>
                @if($kegiatanList->isEmpty())
                    <p class="text-sm text-gray-500 mt-2">Belum ada kegiatan pada anggaran aktif.</p>
                @endif
            </form>

            @if($kegiatanDipilih)
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-4 sm:p-6 text-gray-900 dark:text-gray-100">
                    <h3 class="text-lg font-bold mb-4">{{ $kegiatanDipilih->namagiat }}</h3>
                    @can('kelola-anggaran')
                    <div class="mb-5 rounded-lg border border-purple-200 bg-purple-50 p-4 dark:bg-purple-900/20 dark:border-purple-800">
                        <div class="flex flex-wrap items-end gap-3">
                            <div class="w-28">
                                <label for="ppn-persen-kegiatan"
                                    class="mb-1 block text-xs font-bold uppercase text-gray-600 dark:text-gray-300">
                                    Pajak (%)
                                </label>
                                <input type="number" id="ppn-persen-kegiatan" value="12" min="0" max="100" step="0.01"
                                    class="w-full rounded-md border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                            </div>
                            <label class="inline-flex items-center gap-2 pb-2 text-sm text-gray-700 dark:text-gray-200">
                                <input type="checkbox" id="tanpa-ppn-kegiatan" data-ppn-input="ppn-persen-kegiatan"
                                    onchange="togglePpnKegiatan(this)"
                                    class="rounded border-gray-300 text-purple-600 shadow-sm focus:ring-purple-500">
                                Tanpa PPN
                            </label>
                            <button type="button" id="btn-cari-id-kegiatan"
                                data-url-template="{{ route('arkas.cari-id', ['kegiatanId' => $kegiatanId, 'id' => '__rkas_id__']) }}"
                                data-rkas-ids="{{ implode(',', $rkasIds) }}"
                                onclick="cariIdSemuaKomponen()"
                                @disabled($rkasIds === [])
                                class="px-4 py-2 bg-purple-600 hover:bg-purple-700 disabled:bg-gray-400 text-white text-sm font-bold rounded-md">
                                Cari ID dengan AI untuk semua komponen
                            </button>
                            <button type="button" id="btn-simpan-semua-saran"
                                data-url="{{ route('arkas.simpan-semua-saran', ['kegiatanId' => $kegiatanId]) }}"
                                onclick="simpanSemuaSaranId()"
                                @disabled($rkasIds === [])
                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:bg-gray-400 text-white text-sm font-bold rounded-md">
                                Simpan ID rekomendasi AI
                            </button>
                        </div>
                        <p id="status-cari-id-kegiatan" class="mt-2 text-sm text-gray-600 dark:text-gray-300" aria-live="polite">
                            Harga pencocokan dihitung dari harga satuan RKAS ditambah pajak yang dipilih. Centang Tanpa PPN untuk mencocokkan tanpa pajak.
                        </p>
                    </div>
                    @endcan

                    {{-- TABEL UTAMA --}}
                    <div class="overflow-x-auto">
                        <table
                            class="min-w-[900px] divide-y divide-gray-200 dark:divide-gray-700 border dark:border-gray-700 text-sm dark:[&_tbody_td]:text-gray-200">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th
                                        class="px-4 py-3 text-left font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Kegiatan</th>
                                    <th
                                        class="px-4 py-3 text-left font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Kode Rekening</th>
                                    <th
                                        class="px-4 py-3 text-left font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Komponen</th>
                                    <th
                                        class="px-4 py-3 text-right font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Harga Satuan</th>
                                    <th
                                        class="px-4 py-3 text-center font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Satuan</th>
                                    <th
                                        class="px-4 py-3 text-right font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Total Pagu</th>
                                    <th
                                        class="px-4 py-3 text-center font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Aksi</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse($dataRkas as $rkas)
                                @php
                                // Cek apakah relasi arkasChecklist ada datanya?
                                // Jika ada, ambil kolom 'status'. Jika tidak ada (null), anggap false (belum input).
                                $isInputted = $rkas->arkasChecklist->status ?? false;
                                $hasAiId = $rkas->aiSuggestion?->selected_at !== null
                                    && (string) $rkas->idkomponen === (string) $rkas->aiSuggestion->barang_id;
                                @endphp
                                <tr id="row-{{ $rkas->id }}"
                                    class="hover:bg-gray-200 dark:hover:bg-gray-700 transition {{ $rkas->arkasChecklist?->status ? 'bg-green-100 dark:bg-green-900/30' : 'bg-white dark:bg-gray-800' }}">
                                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300 align-top">
                                        {{ $rkas->kegiatan->namagiat ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300 align-top">
                                        <div class="font-semibold">{{ $rkas->korek->kode ?? '-' }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{
                                            $rkas->korek->uraian_singkat ?? '' }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-900 dark:text-gray-100 font-medium align-top">
                                        {{ $rkas->namakomponen }}
                                    </td>
                                    <td
                                        class="px-4 py-3 text-gray-700 dark:text-gray-300 text-right align-top whitespace-nowrap">
                                        Rp {{ number_format($rkas->hargasatuan, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300 text-center align-top">
                                        {{ $rkas->satuan }}
                                    </td>
                                    <td
                                        class="px-4 py-3 font-bold text-green-700 text-right align-top whitespace-nowrap">
                                        Rp {{ number_format($rkas->totalharga, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-center align-top">
                                        <button type="button" id="btn-rinci-{{ $rkas->id }}"
                                            onclick="openModal('modal-rinci-{{ $rkas->id }}')"
                                            data-ai-id="{{ $hasAiId ? $rkas->aiSuggestion->barang_id : '' }}"
                                            title="{{ $hasAiId ? 'ID barang rekomendasi AI sudah diterapkan' : 'Belum menggunakan ID dari rekomendasi AI' }}"
                                            class="inline-flex items-center px-3 py-1 {{ $hasAiId ? 'bg-blue-600 hover:bg-blue-700 focus:ring-blue-500' : 'bg-amber-600 hover:bg-amber-700 focus:ring-amber-500' }} text-white text-xs font-bold rounded shadow transition focus:outline-none focus:ring-2 focus:ring-offset-2">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                                                </path>
                                            </svg>
                                            Rincian
                                        </button>
                                    </td>
                                    <td class="px-4 py-3 text-center align-top w-10">
                                        <div class="flex flex-col items-center justify-center">
                                            <input type="checkbox" id="cb-table-{{ $rkas->id }}" disabled {{-- 1.
                                                Matikan fungsi input --}} {{ $isInputted ? 'checked' : '' }} {{-- 2.
                                                Tambahkan opacity-100 agar warnanya tetap terang meski disabled --}}
                                                class="w-5 h-5 text-green-600 border-gray-300 rounded focus:ring-green-500 cursor-default opacity-100 shadow-sm">
                                            <span class="text-[10px] text-gray-400 mt-1">Arkas</span>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                        Komponen untuk kegiatan ini tidak ditemukan.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    <div class="mt-4">
                        {{ $dataRkas->links() }}
                    </div>
                </div>
            </div>
                @else
                    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-6 text-center">
                        <p class="font-semibold text-blue-800 dark:text-blue-200">
                            Pilih kegiatan terlebih dahulu untuk melihat komponen RKAS.
                        </p>
                    </div>
                @endif
        </div>
    </div>

    {{-- ========================================================== --}}
    {{-- LOOPING MODAL (DILUAR CARD UTAMA) --}}
    {{-- ========================================================== --}}
    @if($dataRkas)
    @foreach($dataRkas as $rkas)
    {{-- Perhatikan z-[9999] agar selalu di atas navbar --}}
    <div id="modal-rinci-{{ $rkas->id }}"
        data-saran-url="{{ route('arkas.saran-ai', ['kegiatanId' => $rkas->idbl, 'id' => $rkas->id]) }}"
        data-cari-url="{{ route('arkas.cari-id', ['kegiatanId' => $rkas->idbl, 'id' => $rkas->id]) }}"
        class="fixed inset-0 z-[9999] hidden overflow-y-auto"
        aria-labelledby="modal-title" role="dialog" aria-modal="true">

        {{-- Overlay Background (Gelap) --}}
        <div class="fixed inset-0 bg-gray-900 bg-opacity-75 transition-opacity backdrop-blur-sm"
            onclick="closeModal('modal-rinci-{{ $rkas->id }}')"></div>

        {{-- Modal Layout Centering --}}
        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">

            {{-- Modal Panel --}}
            <div
                class="relative transform w-full overflow-hidden rounded-lg bg-white dark:bg-gray-800 text-left text-gray-900 dark:text-gray-100 shadow-2xl transition-all sm:my-8 sm:max-w-4xl border border-gray-200 dark:border-gray-700">

                {{-- Header Modal --}}
                <div class="bg-indigo-600 px-4 py-3 sm:px-6 flex justify-between items-center">
                    <h3 class="text-lg leading-6 font-bold text-white" id="modal-title">
                        Detail Rincian RKAS
                    </h3>
                    <button type="button" class="text-white hover:text-gray-200 text-2xl focus:outline-none"
                        onclick="closeModal('modal-rinci-{{ $rkas->id }}')">
                        &times;
                    </button>
                </div>

                {{-- Body Modal --}}
                <div class="bg-white dark:bg-gray-800 px-4 pt-5 pb-4 sm:p-6">
                    <div id="modal-status-container-{{ $rkas->id }}"
                        class="{{ $rkas->arkasChecklist?->status ? 'bg-green-100 border-green-200 dark:bg-green-900/30 dark:border-green-800' : 'bg-yellow-50 border-yellow-200 dark:bg-yellow-900/30 dark:border-yellow-800' }} rounded p-3 mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <input type="checkbox" id="cb-modal-{{ $rkas->id }}" onchange="toggleArkas({{ $rkas->id }})"
                                {{ $rkas->arkasChecklist?->status ? 'checked' : '' }}
                            class="w-6 h-6 text-green-600 border-gray-300 rounded focus:ring-green-500 cursor-pointer">
                            <label for="cb-modal-{{ $rkas->id }}"
                                class="font-bold text-gray-700 dark:text-gray-200 cursor-pointer select-none">
                                Tandai Sudah Diinput ke ARKAS
                            </label>
                        </div>
                        <span id="badge-status-{{ $rkas->id }}"
                            class="px-2 py-1 rounded text-xs font-bold {{ $rkas->arkasChecklist?->status ? 'bg-green-200 text-green-800' : 'bg-gray-200 text-gray-500' }}">
                            {{ $rkas->arkasChecklist?->status ? 'SUDAH' : 'BELUM' }}
                        </span>
                    </div>
                    {{-- Detail Atas --}}
                    <div
                        class="bg-indigo-50 dark:bg-indigo-900/30 p-4 rounded-lg border border-indigo-100 dark:border-indigo-800 mb-6 text-sm">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-xs uppercase font-bold">Kegiatan</p>
                                <p class="font-semibold text-gray-800 dark:text-gray-100 break-words">{{ $rkas->kegiatan->namagiat ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-xs uppercase font-bold">Nama Sub</p>
                                <p class="font-semibold text-gray-800 dark:text-gray-100 break-words">{{ $rkas->namasub ?: '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-xs uppercase font-bold">Kode Rekening
                                </p>
                                <p class="font-semibold text-gray-800 dark:text-gray-100">{{ $rkas->korek->kode ?? '-'
                                    }} <span class="font-normal text-gray-600 dark:text-gray-300">({{
                                        $rkas->korek->uraian_singkat ?? ''
                                        }})</span></p>
                            </div>
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-xs uppercase font-bold">Komponen</p>
                                <p class="font-semibold text-gray-800 dark:text-gray-100 break-words">{{
                                    $rkas->namakomponen }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-xs uppercase font-bold">Spesifikasi</p>
                                <p class="font-semibold text-gray-800 dark:text-gray-100 break-words">{{ $rkas->spek }}
                                </p>
                            </div>

                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-xs uppercase font-bold">Harga & Pajak
                                </p>
                                <div class="flex flex-wrap gap-4">
                                    <span>Harga Satuan: <strong>Rp {{ number_format($rkas->hargasatuan, 0, ',', '.')
                                            }}</strong></span>
                                    @if($rkas->totalpajak > 0)
                                    @php $ppn = $rkas->hargasatuan * 0.12; @endphp
                                    <span
                                        class="text-orange-600 text-xs font-bold bg-orange-100 px-2 rounded flex items-center">+
                                        PPN (12%): Rp {{ number_format($ppn, 0, ',', '.') }} = {{
                                        $ppn+$rkas->hargasatuan }}</span>
                                    @endif
                                </div>
                            </div>
                            @can('kelola-anggaran')
                            <div class="md:col-span-2 space-y-2">
                                <div class="flex flex-wrap items-end gap-2">
                                    <div class="min-w-[180px] flex-1">
                                        <label for="input-idkomponen-{{ $rkas->id }}"
                                            class="block text-gray-500 dark:text-gray-400 text-xs uppercase font-bold mb-1">
                                            ID Komponen
                                        </label>
                                        <input type="text" id="input-idkomponen-{{ $rkas->id }}" value="{{ $rkas->idkomponen }}"
                                            class="w-full min-w-0 text-sm border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 rounded px-2 py-1 focus:ring-indigo-500 focus:border-indigo-500"
                                            placeholder="Masukkan ID Komponen...">
                                    </div>
                                    <button type="button" onclick="saveIdKomponen({{ $rkas->id }})"
                                        class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-2 rounded text-xs font-bold transition flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Simpan
                                    </button>
                                    <span id="msg-idkomponen-{{ $rkas->id }}"
                                        class="text-xs font-bold text-green-600 hidden">Tersimpan!</span>
                                </div>
                            </div>
                            @endcan
                            @can('kelola-anggaran')
                            <div class="md:col-span-2 rounded-lg border border-purple-200 p-3 dark:border-purple-800">
                                <div class="flex flex-wrap items-end gap-3">
                                    <div class="w-28">
                                        <label for="ppn-persen-modal-{{ $rkas->id }}"
                                            class="mb-1 block text-xs font-bold uppercase text-gray-600 dark:text-gray-300">
                                            Pajak (%)
                                        </label>
                                        <input type="number" id="ppn-persen-modal-{{ $rkas->id }}" value="12" min="0" max="100" step="0.01"
                                            class="w-full rounded-md border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                                    </div>
                                    <label class="inline-flex items-center gap-2 pb-2 text-sm text-gray-700 dark:text-gray-200">
                                        <input type="checkbox" id="tanpa-ppn-modal-{{ $rkas->id }}"
                                            data-ppn-input="ppn-persen-modal-{{ $rkas->id }}" onchange="togglePpnKegiatan(this)"
                                            class="rounded border-gray-300 text-purple-600 shadow-sm focus:ring-purple-500">
                                        Tanpa PPN
                                    </label>
                                    <button type="button" id="btn-cari-id-modal-{{ $rkas->id }}"
                                        onclick="cariIdKomponenModal({{ $rkas->id }})"
                                        class="rounded bg-purple-600 px-3 py-2 text-xs font-bold text-white hover:bg-purple-700">
                                        Cari ID Barang dengan AI
                                    </button>
                                    <span id="status-cari-id-modal-{{ $rkas->id }}" class="text-xs text-gray-600 dark:text-gray-300" aria-live="polite"></span>
                                </div>
                            </div>
                            @endcan
                            <p id="status-muat-saran-{{ $rkas->id }}"
                                class="md:col-span-2 hidden text-xs text-gray-500 dark:text-gray-400" aria-live="polite"></p>
                            <div id="ai-saran-{{ $rkas->id }}" hidden
                                class="md:col-span-2 rounded-lg border border-emerald-200 bg-emerald-50 p-3 dark:bg-emerald-900/20 dark:border-emerald-800">
                                <p class="text-xs font-bold uppercase text-emerald-800 dark:text-emerald-300">Rekomendasi ID Barang dari AI</p>
                                <p class="mt-1 text-sm text-gray-800 dark:text-gray-100">
                                    ID: <strong id="ai-saran-id-{{ $rkas->id }}"></strong> ·
                                    <span id="ai-saran-nama-{{ $rkas->id }}"></span> ·
                                    Harga maksimal Rp <span id="ai-saran-harga-{{ $rkas->id }}"></span>
                                </p>
                                <p id="ai-saran-alasan-{{ $rkas->id }}"
                                    hidden class="mt-1 text-xs text-gray-600 dark:text-gray-300"></p>
                                <p id="idkomponen-terpilih-{{ $rkas->id }}" class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                                    ID komponen saat ini: {{ $rkas->idkomponen ?: 'belum dipilih' }}
                                </p>
                                @role('admin|bendahara')
                                <div class="mt-2 flex items-center gap-2">
                                    <button type="button" id="btn-pilih-saran-{{ $rkas->id }}"
                                        data-url="{{ route('arkas.pilih-saran', ['kegiatanId' => $rkas->idbl, 'id' => $rkas->id]) }}"
                                        onclick="pilihSaranIdKomponen({{ $rkas->id }})"
                                        class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded">
                                        Gunakan ID barang ini
                                    </button>
                                    <span id="status-pilih-saran-{{ $rkas->id }}" class="text-xs text-emerald-700 dark:text-emerald-300"></span>
                                </div>
                                @endrole
                            </div>
                            <div class="flex items-center gap-2">
                                <p class="text-gray-500 dark:text-gray-400 text-xs uppercase font-bold">Satuan</p>
                                <p class="font-semibold text-gray-800 dark:text-gray-100">{{ $rkas->satuan }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- Grid Bulanan (3 Kolom) --}}
                    <h4
                        class="font-bold text-gray-700 dark:text-gray-200 mb-3 border-b border-gray-200 dark:border-gray-700 pb-2">
                        Rincian Anggaran Kas (AKB)</h4>
                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 max-h-[400px] overflow-y-auto pr-1">
                        @foreach(range(1,12) as $bulan)
                        @php
                        $detail = $rkas->akbRincis->firstWhere('bulan', $bulan);
                        $hasData = $detail && $detail->nominal > 0;
                        $namaBulan = \Carbon\Carbon::create()->month($bulan)->translatedFormat('F');
                        @endphp

                        <div
                            class="border dark:border-gray-700 rounded p-3 flex flex-col justify-between transition-all
                                {{ $hasData ? 'bg-white dark:bg-gray-800 border-green-300 dark:border-green-800 shadow-sm ring-1 ring-green-100' : 'bg-gray-50 dark:bg-gray-900 text-gray-400' }}">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-xs font-bold uppercase">{{ $namaBulan }}</span>
                                @if($hasData)
                                <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7"></path>
                                </svg>
                                @endif
                            </div>
                            <div class="flex justify-between items-end text-sm">
                                <div class="text-xs">
                                    Vol: <span class="font-bold">{{ $hasData ? $detail->volume : '-' }}</span>
                                </div>
                                <div class="font-bold {{ $hasData ? 'text-gray-800 dark:text-gray-100' : '' }}">
                                    {{ $hasData ? 'Rp '.number_format($detail->nominal, 0, ',', '.') : '-' }}
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    {{-- Total Bawah --}}
                    <div class="mt-4 bg-gray-800 text-white p-3 rounded-lg flex justify-between items-center shadow">
                        <span class="font-bold text-sm uppercase tracking-wide">Total Setahun</span>
                        <div class="text-right flex items-center gap-4">
                            <span class="text-xs text-gray-300">Total Volume: <b class="text-white">{{
                                    $rkas->akbRincis->sum('volume') }}</b></span>
                            <span class="font-bold text-lg text-green-400">Rp {{
                                number_format($rkas->akbRincis->sum('nominal'), 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Footer Modal --}}
                <div
                    class="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-gray-200 dark:border-gray-600">
                    <button type="button"
                        class="w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-800 text-base font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-600 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm transition"
                        onclick="closeModal('modal-rinci-{{ $rkas->id }}')">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endforeach
    @endif

    {{-- Script JavaScript --}}
    <script>
        // --- FUNGSI MODAL ---
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if(modal) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                muatSaranAiKomponen(modalId.replace('modal-rinci-', ''), modal.dataset.saranUrl);
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if(modal) {
                modal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }
        }

        document.onkeydown = function(evt) {
            evt = evt || window.event;
            if (evt.keyCode == 27) {
                document.querySelectorAll('[id^="modal-rinci-"]').forEach(modal => {
                    modal.classList.add('hidden');
                });
                document.body.style.overflow = 'auto';
            }
        };

        // --- FUNGSI UPDATE STATUS CHECKLIST (OPTIMISTIC UI) ---
        function toggleArkas(id) {
            // 1. Ambil elemen UI
            const row = document.getElementById('row-' + id);
            const cbTable = document.getElementById('cb-table-' + id);
            const cbModal = document.getElementById('cb-modal-' + id);
            const badgeModal = document.getElementById('badge-status-' + id);

            // 2. Tentukan Status Baru berdasarkan input yang diklik
            // Kita ambil status dari salah satu checkbox yang ada
            let isChecked = false;
            if (cbModal) isChecked = cbModal.checked;
            else if (cbTable) isChecked = cbTable.checked;

            // 3. UPDATE VISUAL LANGSUNG (Jangan tunggu server!)
            updateVisualElements(isChecked, row, cbTable, cbModal, badgeModal);

            // 4. Kirim Request ke Server (Background Process)
            fetch(`/arkas/toggle-status/${id}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json'
                },
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    // Jika GAGAL: Balikkan tampilan ke status sebelumnya (Undo)
                    alert('Gagal menyimpan status ke server.');
                    updateVisualElements(!isChecked, row, cbTable, cbModal, badgeModal);
                }
                // Jika SUKSES: Tidak perlu apa-apa, karena visual sudah diupdate di langkah 3
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan koneksi internet.');
                // Jika ERROR: Balikkan tampilan ke status sebelumnya (Undo)
                updateVisualElements(!isChecked, row, cbTable, cbModal, badgeModal);
            });
        }

        // Fungsi helper untuk mengubah tampilan CSS/HTML
    function updateVisualElements(isChecked, row, cbTable, cbModal, badgeModal) {
        // Ambil ID dari elemen baris untuk mencari container modal
        // row.id formatnya "row-123", kita butuh "123"
        let id = null;
        if(row) {
            id = row.id.replace('row-', '');
        } else if(cbModal) {
            // Fallback jika row tidak ditemukan (jarang terjadi)
            id = cbModal.id.replace('cb-modal-', '');
        }

        // Ambil elemen Container Status di Modal
        const modalContainer = document.getElementById('modal-status-container-' + id);

        if (isChecked) {
            // -- JIKA STATUS: SUDAH (CHECKED) --

            // 1. Warna Baris Tabel (Hijau)
            if(row) {
                row.classList.remove('bg-white', 'dark:bg-gray-800');
                row.classList.add('bg-green-100', 'dark:bg-green-900/30');
            }

            // 2. Centang Checkbox
            if(cbTable) cbTable.checked = true;
            if(cbModal) cbModal.checked = true;

            // 3. Update Badge di Modal
            if(badgeModal) {
                badgeModal.innerText = "SUDAH";
                badgeModal.className = "px-2 py-1 rounded text-xs font-bold bg-green-200 text-green-800";
            }

            // 4. UBAH BACKGROUND CONTAINER MODAL JADI HIJAU (BARU)
            if(modalContainer) {
                modalContainer.classList.remove('bg-yellow-50', 'border-yellow-200', 'dark:bg-yellow-900/30', 'dark:border-yellow-800');
                modalContainer.classList.add('bg-green-100', 'border-green-200', 'dark:bg-green-900/30', 'dark:border-green-800');
            }

        } else {
            // -- JIKA STATUS: BELUM (UNCHECKED) --

            // 1. Warna Baris Tabel (Putih)
            if(row) {
                row.classList.remove('bg-green-100', 'dark:bg-green-900/30');
                row.classList.add('bg-white', 'dark:bg-gray-800');
            }

            // 2. Uncheck Checkbox
            if(cbTable) cbTable.checked = false;
            if(cbModal) cbModal.checked = false;

            // 3. Update Badge di Modal
            if(badgeModal) {
                badgeModal.innerText = "BELUM";
                badgeModal.className = "px-2 py-1 rounded text-xs font-bold bg-gray-200 text-gray-500";
            }

            // 4. KEMBALIKAN BACKGROUND CONTAINER MODAL JADI KUNING (BARU)
            if(modalContainer) {
                modalContainer.classList.remove('bg-green-100', 'border-green-200', 'dark:bg-green-900/30', 'dark:border-green-800');
                modalContainer.classList.add('bg-yellow-50', 'border-yellow-200', 'dark:bg-yellow-900/30', 'dark:border-yellow-800');
            }
        }
    }
    </script>

    <script>
        function togglePpnKegiatan(checkbox) {
            const input = document.getElementById(checkbox.dataset.ppnInput);

            if (checkbox.checked) {
                input.dataset.previousValue = input.value;
                input.value = '0';
                input.disabled = true;
                return;
            }

            input.disabled = false;
            input.value = input.dataset.previousValue || '12';
        }

        async function cariIdSemuaKomponen() {
            const button = document.getElementById('btn-cari-id-kegiatan');
            const status = document.getElementById('status-cari-id-kegiatan');
            const rkasIds = button.dataset.rkasIds.split(',').filter(Boolean);
            const tanpaPpn = document.getElementById('tanpa-ppn-kegiatan').checked;
            const ppn = tanpaPpn ? 0 : Number(document.getElementById('ppn-persen-kegiatan').value);

            if (!Number.isFinite(ppn) || ppn < 0 || ppn > 100) {
                status.textContent = 'Masukkan pajak antara 0 sampai 100 persen.';
                return;
            }

            const labelPajak = tanpaPpn ? 'tanpa PPN' : `dengan pajak ${ppn}%`;
            if (!confirm(`Cari rekomendasi ID untuk ${rkasIds.length} komponen kegiatan ${labelPajak}?`)) {
                return;
            }

            button.disabled = true;
            let berhasil = 0;
            let tidakDitemukan = 0;
            let gagal = 0;
            let pesanGagal = '';

            try {
                for (let index = 0; index < rkasIds.length; index++) {
                    status.textContent = `Memproses komponen ${index + 1} dari ${rkasIds.length}...`;
                    const url = button.dataset.urlTemplate.replace('__rkas_id__', encodeURIComponent(rkasIds[index]));
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ ppn_persen: ppn })
                    });
                    const data = await response.json();

                    if (response.ok) {
                        berhasil++;
                        tampilkanSaranIdKomponen(rkasIds[index], data);
                    } else if (response.status === 422) {
                        tidakDitemukan++;
                        const card = document.getElementById('ai-saran-' + rkasIds[index]);
                        if (card) card.hidden = true;
                    } else {
                        gagal++;
                        pesanGagal = data.message || 'Terjadi kesalahan saat menghubungi DeepSeek.';
                        break;
                    }
                }
            } catch (error) {
                gagal++;
                pesanGagal = error.message || 'Koneksi terputus saat mencari ID.';
            } finally {
                button.disabled = false;
            }

            status.textContent = `Selesai ${labelPajak}: ${berhasil} rekomendasi tersimpan, ${tidakDitemukan} tidak ditemukan, ${gagal} gagal. Rekomendasi di halaman ini langsung diperbarui; hasil untuk halaman lain tersimpan dan tampil saat dibuka. ${pesanGagal}`;
        }

        async function cariIdKomponenModal(id) {
            const modal = document.getElementById('modal-rinci-' + id);
            const button = document.getElementById('btn-cari-id-modal-' + id);
            const status = document.getElementById('status-cari-id-modal-' + id);
            const tanpaPpn = document.getElementById('tanpa-ppn-modal-' + id).checked;
            const ppn = tanpaPpn ? 0 : Number(document.getElementById('ppn-persen-modal-' + id).value);

            if (!Number.isFinite(ppn) || ppn < 0 || ppn > 100) {
                status.textContent = 'Masukkan pajak antara 0 sampai 100 persen.';
                return;
            }

            button.disabled = true;
            status.textContent = 'AI sedang mencari rekomendasi...';

            try {
                const response = await fetch(modal.dataset.cariUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ ppn_persen: ppn })
                });
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Gagal mencari rekomendasi ID barang.');
                }

                tampilkanSaranIdKomponen(id, data);
                status.textContent = `Rekomendasi ditemukan ${tanpaPpn ? 'tanpa PPN' : `dengan pajak ${ppn}%`}. Periksa hasil lalu klik Gunakan ID barang ini.`;
            } catch (error) {
                status.textContent = error.message || 'Terjadi kesalahan saat mencari ID barang.';
            } finally {
                button.disabled = false;
            }
        }

        async function simpanSemuaSaranId() {
            const button = document.getElementById('btn-simpan-semua-saran');
            const status = document.getElementById('status-cari-id-kegiatan');

            if (!confirm('Simpan rekomendasi AI untuk semua komponen yang memiliki rekomendasi valid? ID barang yang sudah terisi akan diganti dengan rekomendasi AI.')) {
                return;
            }

            button.disabled = true;

            try {
                const response = await fetch(button.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Gagal menyimpan ID rekomendasi AI.');
                }

                data.items.forEach(item => {
                    const id = item.rkas_id;
                    const input = document.getElementById('input-idkomponen-' + id);
                    const currentId = document.getElementById('idkomponen-terpilih-' + id);
                    const selectStatus = document.getElementById('status-pilih-saran-' + id);
                    const detailButton = document.getElementById('btn-rinci-' + id);

                    if (input) input.value = item.idkomponen;
                    if (currentId) currentId.textContent = `ID komponen saat ini: ${item.idkomponen}`;
                    if (selectStatus) selectStatus.textContent = 'ID berhasil disimpan.';
                    if (detailButton) detailButton.dataset.aiId = item.idkomponen;
                    updateRincianButton(id);
                });

                status.textContent = `${data.updated} ID rekomendasi berhasil disimpan. ${data.skipped} komponen dilewati karena rekomendasi tidak lagi valid.`;
            } catch (error) {
                status.textContent = error.message || 'Terjadi kesalahan saat menyimpan ID rekomendasi.';
            } finally {
                button.disabled = false;
            }
        }

        function updateRincianButton(id) {
            const button = document.getElementById('btn-rinci-' + id);
            if (!button) return;
            const input = document.getElementById('input-idkomponen-' + id);
            const hasAppliedAiId = Boolean(button.dataset.aiId)
                && input
                && input.value.trim() === button.dataset.aiId;

            button.classList.remove(
                'bg-amber-600', 'hover:bg-amber-700', 'focus:ring-amber-500',
                'bg-blue-600', 'hover:bg-blue-700', 'focus:ring-blue-500'
            );
            button.classList.add(
                ...(hasAppliedAiId
                    ? ['bg-blue-600', 'hover:bg-blue-700', 'focus:ring-blue-500']
                    : ['bg-amber-600', 'hover:bg-amber-700', 'focus:ring-amber-500'])
            );
            button.title = hasAppliedAiId
                ? 'ID barang rekomendasi AI sudah diterapkan'
                : 'Belum menggunakan ID dari rekomendasi AI';
        }

        function tampilkanSaranIdKomponen(id, data) {
            const card = document.getElementById('ai-saran-' + id);
            if (!card) return;

            card.hidden = false;
            document.getElementById('ai-saran-id-' + id).textContent = data.id_barang;
            document.getElementById('ai-saran-nama-' + id).textContent = data.nama_barang;
            document.getElementById('ai-saran-harga-' + id).textContent =
                new Intl.NumberFormat('id-ID').format(data.harga_maksimal);

            const alasan = document.getElementById('ai-saran-alasan-' + id);
            alasan.textContent = data.alasan || '';
            alasan.hidden = !data.alasan;

            const pilihStatus = document.getElementById('status-pilih-saran-' + id);
            if (pilihStatus) pilihStatus.textContent = data.selected ? 'Sudah dipilih' : '';
        }

        async function muatSaranAiKomponen(id, url) {
            const card = document.getElementById('ai-saran-' + id);
            const status = document.getElementById('status-muat-saran-' + id);
            card.hidden = true;
            status.hidden = false;
            status.textContent = 'Memuat rekomendasi AI...';

            try {
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Gagal memuat rekomendasi AI.');
                }

                if (!data.suggestion) {
                    status.textContent = 'Belum ada rekomendasi AI untuk komponen ini.';
                    return;
                }

                tampilkanSaranIdKomponen(id, data.suggestion);
                status.hidden = true;
            } catch (error) {
                status.textContent = error.message || 'Terjadi kesalahan saat memuat rekomendasi AI.';
            }
        }

        async function pilihSaranIdKomponen(id) {
            const button = document.getElementById('btn-pilih-saran-' + id);
            const status = document.getElementById('status-pilih-saran-' + id);
            const currentId = document.getElementById('idkomponen-terpilih-' + id);
            button.disabled = true;

            try {
                const response = await fetch(button.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Gagal menggunakan rekomendasi ID.');
                }

                currentId.textContent = `ID komponen saat ini: ${data.idkomponen}`;
                const inputField = document.getElementById('input-idkomponen-' + id);
                if (inputField) inputField.value = data.idkomponen;
                const detailButton = document.getElementById('btn-rinci-' + id);
                if (detailButton) detailButton.dataset.aiId = data.idkomponen;
                updateRincianButton(id);
                status.textContent = 'ID berhasil dipilih.';
            } catch (error) {
                status.textContent = error.message || 'Terjadi kesalahan saat memilih ID.';
            } finally {
                button.disabled = false;
            }
        }
    </script>

    {{-- Script Simpan ID Komponen (Biarkan tetap ada) --}}
    <script>
        function saveIdKomponen(id) {
            const inputField = document.getElementById('input-idkomponen-' + id);
            const msgSpan = document.getElementById('msg-idkomponen-' + id);
            const newValue = inputField.value;

            fetch(`/arkas/update-idkomponen/${id}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ idkomponen: newValue })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateRincianButton(id);
                    msgSpan.classList.remove('hidden');
                    inputField.classList.add('border-green-500', 'bg-green-50');
                    setTimeout(() => {
                        msgSpan.classList.add('hidden');
                        inputField.classList.remove('border-green-500', 'bg-green-50');
                    }, 2000);
                } else {
                    alert('Gagal menyimpan ID Komponen');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan koneksi.');
            });
        }
    </script>
</x-app-layout>
