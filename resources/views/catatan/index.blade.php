<x-app-layout>


    <div class="max-w-screen-2xl mx-auto py-8 px-4 sm:px-6 lg:px-8">

        {{-- Header --}}
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-2xl font-bold tracking-tight text-gray-900">Catatan &amp; Tindak Lanjut</h3>
                <p class="mt-1 text-sm text-gray-500">
                    {{ $sekolah->nama_sekolah ?? $sekolah->name ?? '' }}
                    @if ($anggaran)
                    <span class="mx-1">&middot;</span> Anggaran aktif: {{ $anggaran->nama_anggaran }} {{
                    $anggaran->tahun }}
                    @endif
                </p>
            </div>
            <button type="button" onclick="openCatatanCreateModal()"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                <i class="fa fa-plus"></i> Tambah Catatan
            </button>
        </div>

        {{-- Alert Messages --}}
        @if (session('success'))
        <div class="mb-6 p-4 rounded-lg bg-green-50 border-l-4 border-green-500 shadow-sm flex items-start"
            role="alert">
            <i class="fa fa-check-circle text-green-500 mt-0.5 mr-3"></i>
            <div>
                <h3 class="text-sm font-medium text-green-800">Berhasil</h3>
                <div class="mt-1 text-sm text-green-700">{{ session('success') }}</div>
            </div>
        </div>
        @endif

        @if (session('error'))
        <div class="mb-6 p-4 rounded-lg bg-rose-50 border-l-4 border-rose-500 shadow-sm flex items-start" role="alert">
            <i class="fa fa-exclamation-circle text-rose-500 mt-0.5 mr-3"></i>
            <div>
                <h3 class="text-sm font-medium text-rose-800">Gagal</h3>
                <div class="mt-1 text-sm text-rose-700">{{ session('error') }}</div>
            </div>
        </div>
        @endif

        @if ($errors->any())
        <div class="mb-6 p-4 rounded-lg bg-rose-50 border-l-4 border-rose-500 shadow-sm" role="alert">
            <h3 class="text-sm font-medium text-rose-800">Terdapat {{ $errors->count() }} kesalahan input:</h3>
            <ul class="mt-1 text-sm text-rose-700 list-disc list-inside">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Ringkasan tindak lanjut --}}
        @php
        $total = $catatans->count();
        $sudah = $catatans->where('is_tl', true)->count();
        $persen = $total ? round($sudah / $total * 100) : 0;
        @endphp
        <div class="ct-summary">
            <div class="ct-progress">
                <span>Progres tindak lanjut</span>
                <strong>{{ $persen }}%</strong>
                <div class="ct-track"><i style="width: {{ $persen }}%"></i></div>
            </div>
            <div class="ct-stat"><span>Total catatan</span><strong>{{ $total }}</strong></div>
            <div class="ct-stat ct-ok"><span>Sudah di-TL</span><strong>{{ $sudah }}</strong></div>
            <div class="ct-stat ct-wait"><span>Belum di-TL</span><strong>{{ $total - $sudah }}</strong></div>
        </div>

        <div class="grid grid-cols-1 gap-6 items-start">

            {{-- Form Tambah Catatan --}}
            <div class="hidden">
                <div class="bg-white rounded-xl shadow-md border-t-4 border-blue-600 p-6">
                    <h4 class="font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fa fa-plus-circle text-blue-600 mr-2"></i> Tambah Catatan
                    </h4>
                    @if ($anggarans->isEmpty())
                    <p class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                        Belum ada tahun anggaran untuk sekolah ini. Tambahkan anggaran sebelum membuat catatan.
                    </p>
                    @endif

                    <form action="{{ route('catatan.store') }}" method="POST" enctype="multipart/form-data"
                        class="space-y-4">
                        @csrf
                        <div>
                            <label for="anggaran_id" class="block text-sm font-semibold text-gray-700 mb-1">Tahun
                                anggaran</label>
                            <select id="anggaran_id" name="anggaran_id" required
                                class="block w-full text-sm border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                @foreach ($anggarans as $pilihanAnggaran)
                                <option value="{{ $pilihanAnggaran->id }}" {{ (string) old('anggaran_id', $anggaran?->
                                    id) === (string) $pilihanAnggaran->id ? 'selected' : '' }}>
                                    {{ $pilihanAnggaran->nama_anggaran }} · {{ $pilihanAnggaran->tahun }}
                                </option>
                                @endforeach
                            </select>
                            @error('anggaran_id')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Isi Catatan</label>
                            <textarea name="catatan" rows="4"
                                class="block w-full text-sm border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('catatan') border-rose-500 @enderror"
                                placeholder="Tulis catatan di sini...">{{ old('catatan') }}</textarea>
                            @error('catatan')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Lampiran (opsional, maks. 10
                                berkas)</label>
                            <input type="file" name="files[]" multiple
                                accept="image/png, image/jpeg, image/webp, application/pdf"
                                class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 @error('file') border-rose-500 @enderror">
                            <p class="mt-1 text-xs text-gray-500">PDF atau gambar JPG, PNG, WEBP; maksimal 5 MB per
                                berkas.</p>
                            @error('files')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                            @error('files.*')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="is_tl" value="1"
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" {{ old('is_tl')
                                ? 'checked' : '' }}>
                            Tandai sebagai Tindak Lanjut (TL)
                        </label>

                        <button type="submit" {{ $anggarans->isEmpty() ? 'disabled' : '' }}
                            class="w-full inline-flex justify-center items-center px-4 py-2.5 bg-blue-600
                            hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors
                            duration-200">
                            <i class="fa fa-save mr-2"></i> Simpan Catatan
                        </button>
                    </form>
                </div>
            </div>

            {{-- Daftar Catatan --}}
            <div>
                <div class="ct-card">

                    <div
                        class="flex flex-col gap-3 border-b border-gray-200 px-6 py-4 lg:flex-row lg:items-center lg:justify-between">
                        <h4 class="font-semibold text-gray-900">Daftar Catatan</h4>

                        {{-- Filter tahun dan triwulan catatan --}}
                        <form method="GET" class="flex flex-wrap items-center gap-2">
                            <label for="filter-anggaran" class="text-sm text-gray-600 whitespace-nowrap">Tahun:</label>
                            <select id="filter-anggaran" name="anggaran" onchange="this.form.submit()"
                                class="block w-44 pl-3 pr-8 py-2 text-sm border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white">
                                <option value="semua" {{ $filterAnggaran==='semua' ? 'selected' : '' }}>Semua tahun
                                </option>
                                @foreach ($anggarans as $pilihanAnggaran)
                                <option value="{{ $pilihanAnggaran->id }}" {{ $filterAnggaran===(string)
                                    $pilihanAnggaran->id ? 'selected' : '' }}>
                                    {{ $pilihanAnggaran->nama_anggaran }} · {{ $pilihanAnggaran->tahun }}
                                </option>
                                @endforeach
                            </select>
                            <label for="filter-tw" class="text-sm text-gray-600 whitespace-nowrap">Triwulan:</label>
                            <select id="filter-tw" name="tw" onchange="this.form.submit()"
                                class="block w-36 pl-3 pr-8 py-2 text-sm border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white">
                                <option value="semua" {{ (string) $filterTw==='semua' ? 'selected' : '' }}>Semua
                                    Triwulan</option>
                                @for ($i = 1; $i <= 4; $i++) <option value="{{ $i }}" {{ (string) $filterTw===(string)
                                    $i ? 'selected' : '' }}>Triwulan {{ $i }}</option>
                                    @endfor
                            </select>
                        </form>
                    </div>

                    <link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet">
                    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css" rel="stylesheet">
                    <style>
                        #catatan-table_wrapper {
                            font-size: .875rem;
                            color: #374151;
                        }

                        .catatan-bar {
                            display: flex;
                            flex-wrap: wrap;
                            align-items: center;
                            justify-content: space-between;
                            gap: .75rem;
                            padding: 1rem 1.5rem;
                        }

                        .catatan-scroll {
                            overflow-x: auto;
                            border-top: 1px solid #e5e7eb;
                            border-bottom: 1px solid #e5e7eb;
                        }

                        #catatan-table_wrapper .dataTables_length label,
                        #catatan-table_wrapper .dataTables_filter label {
                            display: inline-flex;
                            align-items: center;
                            gap: .5rem;
                        }

                        #catatan-table_wrapper .dataTables_length select,
                        #catatan-table_wrapper .dataTables_filter input {
                            border: 1px solid #d1d5db;
                            border-radius: .5rem;
                            padding: .45rem .75rem;
                            font-size: .875rem;
                            background-color: #fff;
                        }

                        #catatan-table_wrapper .dataTables_length select {
                            width: 5.5rem;
                            padding-right: 2rem;
                        }

                        #catatan-table_wrapper .dataTables_filter input {
                            width: 18rem;
                            max-width: 100%;
                            margin: 0;
                        }

                        #catatan-table {
                            width: 100% !important;
                            margin: 0 !important;
                            border-collapse: collapse;
                        }

                        #catatan-table thead th {
                            background: #f9fafb;
                            color: #4b5563;
                            font-weight: 600;
                            text-align: left;
                            white-space: nowrap;
                            padding: .75rem 1rem;
                            border-bottom: 1px solid #e5e7eb;
                        }

                        #catatan-table tbody td {
                            padding: .75rem 1rem;
                            vertical-align: top;
                            border-top: 1px solid #f3f4f6;
                        }

                        #catatan-table tbody tr:hover td {
                            background: #f8fafc;
                            box-shadow: none;
                        }

                        #catatan-table td.col-judul {
                            font-weight: 600;
                            color: #111827;
                            min-width: 12rem;
                        }

                        #catatan-table td.col-catatan {
                            min-width: 16rem;
                            max-width: 28rem;
                            overflow-wrap: anywhere;
                            line-height: 1.6;
                        }

                        #catatan-table td.col-nowrap {
                            white-space: nowrap;
                        }

                        #catatan-table_wrapper .dataTables_info {
                            padding: 0;
                            color: #6b7280;
                        }

                        #catatan-table_wrapper .dataTables_paginate {
                            padding: 0;
                        }

                        #catatan-table_wrapper .paginate_button {
                            border-radius: .5rem !important;
                            border: 1px solid transparent !important;
                            padding: .35rem .75rem !important;
                        }

                        #catatan-table_wrapper .paginate_button:hover {
                            background: #f3f4f6 !important;
                            color: #111827 !important;
                        }

                        #catatan-table_wrapper .paginate_button.current,
                        #catatan-table_wrapper .paginate_button.current:hover {
                            background: #2563eb !important;
                            color: #fff !important;
                        }

                        #catatan-table_wrapper .paginate_button.disabled:hover {
                            background: transparent !important;
                            color: #9ca3af !important;
                        }

                        .catatan-panel {
                            max-height: calc(100vh - 4rem);
                            overflow-y: auto !important;
                        }

                        @media (max-width: 640px) {

                            #catatan-table_wrapper .dataTables_filter,
                            #catatan-table_wrapper .dataTables_filter label,
                            #catatan-table_wrapper .dataTables_filter input {
                                width: 100%;
                            }
                        }
                    </style>
                    <style>
                        .ct-summary {
                            display: grid;
                            grid-template-columns: 2fr 1fr 1fr 1fr;
                            gap: 1rem;
                            margin-bottom: 1.5rem;
                        }

                        .ct-summary>div {
                            border-radius: 1rem;
                            padding: 1.25rem 1.5rem;
                            background: #fff;
                            border: 1px solid #e2e8f0;
                        }

                        .ct-summary span {
                            display: block;
                            font-size: .875rem;
                            color: #64748b;
                        }

                        .ct-summary strong {
                            display: block;
                            margin-top: .25rem;
                            font-size: 2rem;
                            line-height: 1.2;
                            font-weight: 700;
                            color: #0f172a;
                            font-variant-numeric: tabular-nums;
                        }

                        .ct-summary .ct-progress {
                            background: #1e3a8a;
                            border-color: #1e3a8a;
                        }

                        .ct-progress span,
                        .ct-progress strong {
                            color: #fff;
                        }

                        .ct-track {
                            height: .5rem;
                            margin-top: .75rem;
                            border-radius: 99px;
                            background: rgba(255, 255, 255, .2);
                            overflow: hidden;
                        }

                        .ct-track i {
                            display: block;
                            height: 100%;
                            background: #34d399;
                        }

                        .ct-summary .ct-ok strong {
                            color: #047857;
                        }

                        .ct-summary .ct-wait strong {
                            color: #b45309;
                        }

                        .ct-card {
                            background: #fff;
                            border: 1px solid #e2e8f0;
                            border-radius: 1rem;
                            overflow: hidden;
                            box-shadow: 0 8px 24px -12px rgba(15, 23, 42, .18);
                        }

                        #filter-anggaran,
                        #filter-tw {
                            background-color: #f1f5f9;
                            border-color: transparent;
                            border-radius: .75rem;
                            font-weight: 500;
                        }

                        #catatan-table_wrapper .dataTables_length select,
                        #catatan-table_wrapper .dataTables_filter input {
                            border-radius: .75rem;
                            background-color: #f8fafc;
                        }

                        #catatan-table_wrapper .catatan-scroll {
                            padding: 0 1rem;
                            border-color: #e2e8f0;
                        }

                        #catatan-table {
                            border-collapse: separate;
                            border-spacing: 0;
                        }

                        #catatan-table thead th {
                            background: #fff;
                            color: #64748b;
                            font-size: .8125rem;
                            border-bottom: 2px solid #e2e8f0;
                        }

                        #catatan-table tbody td {
                            padding-top: 1.1rem;
                            padding-bottom: 1.1rem;
                            border-top: 0;
                            border-bottom: 1px solid #f1f5f9;
                            background: #fff;
                        }

                        #catatan-table tbody tr:hover td {
                            background: #eff6ff;
                        }

                        .ct-chip {
                            display: inline-block;
                            padding: .25rem .75rem;
                            border-radius: 99px;
                            font-size: .75rem;
                            font-weight: 600;
                            white-space: nowrap;
                            background: #dbeafe;
                            color: #1d4ed8;
                        }

                        .ct-chip.ct-ok {
                            background: #d1fae5;
                            color: #047857;
                        }

                        .ct-chip.ct-wait {
                            background: #fef3c7;
                            color: #b45309;
                        }

                        #catatan-table td.col-action form {
                            display: inline-block;
                            margin: 0;
                        }

                        #catatan-table td.col-action>div {
                            display: flex;
                            flex-wrap: nowrap;
                            align-items: center;
                            gap: .375rem;
                        }

                        #catatan-table td.col-action :is(a, button) {
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            gap: .35rem;
                            min-width: 2.25rem;
                            height: 2.25rem;
                            margin: 0 .125rem;
                            padding: 0 .7rem !important;
                            border: 1px solid #e2e8f0 !important;
                            border-radius: .625rem !important;
                            background: #fff !important;
                            color: #334155 !important;
                            font-size: .75rem;
                            font-weight: 600;
                        }

                        #catatan-table td.col-action :is(a, button):hover {
                            background: #2563eb !important;
                            border-color: #2563eb !important;
                            color: #fff !important;
                        }

                        #catatan-table td.col-action .ct-danger {
                            color: #be123c !important;
                        }

                        #catatan-table td.col-action .ct-danger:hover {
                            background: #be123c !important;
                            border-color: #be123c !important;
                            color: #fff !important;
                        }

                        @media (max-width: 1024px) {
                            .ct-summary {
                                grid-template-columns: repeat(3, 1fr);
                            }

                            .ct-progress {
                                grid-column: 1 / -1;
                            }
                        }

                        @media (max-width: 480px) {
                            .ct-summary>div {
                                padding: .875rem;
                            }

                            .ct-summary strong {
                                font-size: 1.5rem;
                            }
                        }
                    </style>
                    <div>
                        <table id="catatan-table" class="w-full text-sm">
                            <thead>
                                <tr>
                                    <th>TW</th>
                                    <th>Judul</th>
                                    <th>Tahun Anggaran</th>
                                    <th>Catatan</th>
                                    <th>Lampiran</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    </div>

                    <div id="catatan-edit-modal" x-cloak
                        class="fixed inset-0 z-50 hidden items-center justify-center px-4 py-8">
                        <div class="fixed inset-0 bg-gray-900/60" onclick="closeCatatanEdit()"></div>
                        <div class="catatan-panel relative z-10 w-full max-w-2xl rounded-xl bg-white p-6 shadow-2xl">
                            <div class="mb-5 flex items-center justify-between">
                                <h3 class="text-lg font-bold text-gray-900">Edit Catatan</h3>
                                <button type="button" onclick="closeCatatanEdit()"
                                    class="rounded-lg px-2 py-1 text-gray-500 hover:bg-gray-100">✕</button>
                            </div>
                            <div id="catatan-edit-lampirans" class="mb-4 space-y-2"></div>
                            <form id="catatan-edit-form" method="POST" enctype="multipart/form-data" class="space-y-4">
                                @csrf
                                @method('PATCH')
                                <div>
                                    <label class="mb-1 block text-sm font-semibold text-gray-700">Tahun anggaran</label>
                                    <select id="catatan-edit-anggaran" name="anggaran_id" required
                                        class="block w-full rounded-lg border-gray-300 text-sm">
                                        @foreach ($anggarans as $pilihanAnggaran)
                                        <option value="{{ $pilihanAnggaran->id }}">{{ $pilihanAnggaran->nama_anggaran }}
                                            · {{ $pilihanAnggaran->tahun }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="catatan-edit-judul"
                                        class="mb-1 block text-sm font-semibold text-gray-700">Judul catatan</label>
                                    <input id="catatan-edit-judul" type="text" name="judul" required maxlength="255"
                                        class="block w-full rounded-lg border-gray-300 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold text-gray-700">Isi catatan</label>
                                    <textarea id="catatan-edit-text" name="catatan" rows="4" required
                                        class="block w-full rounded-lg border-gray-300 text-sm"></textarea>
                                </div>
                                <label class="flex items-center gap-2 text-sm text-gray-700">
                                    <input id="catatan-edit-tl" type="checkbox" name="is_tl" value="1">
                                    Tandai sebagai Tindak Lanjut
                                </label>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold text-gray-700">Tambah
                                        lampiran</label>
                                    <input type="file" name="files[]" multiple
                                        accept="image/png,image/jpeg,image/webp,application/pdf"
                                        class="block w-full text-sm text-gray-600">
                                </div>
                                <div class="flex justify-end gap-3 border-t pt-4">
                                    <button type="button" onclick="closeCatatanEdit()"
                                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</button>
                                    <button type="submit"
                                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan
                                        Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div id="catatan-detail-modal" x-cloak
                        class="fixed inset-0 z-50 hidden items-center justify-center px-4 py-8">
                        <div class="fixed inset-0 bg-gray-900/60" onclick="closeCatatanDetail()"></div>
                        <div class="catatan-panel relative z-10 w-full max-w-2xl rounded-xl bg-white shadow-2xl">
                            <div
                                class="flex items-center justify-between border-b border-gray-100 bg-gray-50 px-6 py-4">
                                <div>
                                    <p class="text-xs font-medium text-gray-500">Detail catatan</p>
                                    <h3 id="catatan-detail-judul" class="mt-1 text-lg font-bold text-gray-900"></h3>
                                </div>
                                <button type="button" onclick="closeCatatanDetail()"
                                    class="rounded-lg px-2 py-1 text-gray-500 hover:bg-gray-100"
                                    aria-label="Tutup detail">✕</button>
                            </div>
                            <div class="space-y-5 p-6">
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-3">
                                        <p class="text-xs font-medium text-gray-500">Tahun Anggaran</p>
                                        <p id="catatan-detail-anggaran" class="mt-1 text-sm font-bold text-gray-800">
                                        </p>
                                    </div>
                                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-3">
                                        <p class="text-xs font-medium text-gray-500">Triwulan</p>
                                        <p id="catatan-detail-tw" class="mt-1 text-sm font-bold text-gray-800"></p>
                                    </div>
                                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-3">
                                        <p class="text-xs font-medium text-gray-500">Status TL</p>
                                        <p id="catatan-detail-status" class="mt-1 text-sm font-bold"></p>
                                    </div>
                                </div>
                                <div>
                                    <p class="mb-2 text-sm font-semibold text-gray-700">Isi Catatan</p>
                                    <div id="catatan-detail-text"
                                        class="min-h-28 whitespace-pre-line rounded-xl border border-gray-200 bg-white p-4 text-sm leading-relaxed text-gray-700">
                                    </div>
                                </div>
                                <div>
                                    <p class="mb-2 text-sm font-semibold text-gray-700">Lampiran</p>
                                    <div id="catatan-detail-lampirans" class="flex flex-wrap gap-2"></div>
                                </div>
                                <div class="flex justify-end border-t pt-4">
                                    <button type="button" onclick="closeCatatanDetail()"
                                        class="rounded-lg bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-900">Tutup</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="catatan-create-modal" x-cloak
                        class="fixed inset-0 z-50 hidden items-center justify-center px-4 py-8">
                        <div class="fixed inset-0 bg-gray-900/60" onclick="closeCatatanCreateModal()"></div>
                        <div class="catatan-panel relative z-10 w-full max-w-2xl rounded-xl bg-white shadow-2xl">
                            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                                <div>
                                    <h3 class="text-lg font-bold text-gray-900">Tambah Catatan &amp; Tindak Lanjut</h3>
                                </div>
                                <button type="button" onclick="closeCatatanCreateModal()"
                                    class="rounded-lg px-2 py-1 text-gray-500 hover:bg-gray-100">✕</button>
                            </div>
                            <form action="{{ route('catatan.store') }}" method="POST" enctype="multipart/form-data"
                                class="space-y-5 p-6">
                                @csrf
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="create-catatan-anggaran"
                                            class="mb-1 block text-sm font-semibold text-gray-700">Tahun
                                            anggaran</label>
                                        <select id="create-catatan-anggaran" name="anggaran_id" required
                                            class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                            @foreach ($anggarans as $pilihanAnggaran)
                                            <option value="{{ $pilihanAnggaran->id }}" {{ (string) old('anggaran_id',
                                                $anggaran?->id) === (string) $pilihanAnggaran->id ? 'selected' : '' }}>
                                                {{ $pilihanAnggaran->nama_anggaran }} · {{ $pilihanAnggaran->tahun }}
                                            </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="create-catatan-judul"
                                            class="mb-1 block text-sm font-semibold text-gray-700">Judul catatan</label>
                                        <input id="create-catatan-judul" type="text" name="judul" required
                                            maxlength="255" value="{{ old('judul') }}"
                                            placeholder="Contoh: Kendala pencairan dana"
                                            class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    </div>
                                </div>
                                <div>
                                    <label for="create-catatan-text"
                                        class="mb-1 block text-sm font-semibold text-gray-700">Isi catatan</label>
                                    <textarea id="create-catatan-text" name="catatan" rows="5" required
                                        placeholder="Tuliskan catatan, kendala, atau tindak lanjut..."
                                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('catatan') }}</textarea>
                                </div>
                                <label
                                    class="flex items-center gap-2 rounded-lg border border-gray-200 p-3 text-sm text-gray-700">
                                    <input type="checkbox" name="is_tl" value="1"
                                        class="rounded border-gray-300 text-blue-600" {{ old('is_tl') ? 'checked' : ''
                                        }}>
                                    Tandai sebagai Tindak Lanjut (TL)
                                </label>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold text-gray-700">Lampiran</label>
                                    <input type="file" name="files[]" multiple
                                        accept="image/png,image/jpeg,image/webp,application/pdf"
                                        class="block w-full rounded-lg border-gray-300 text-sm text-gray-600">
                                    <p class="mt-1 text-xs text-gray-500">PDF atau gambar JPG, PNG, WEBP; maksimal 5 MB
                                        per berkas.</p>
                                </div>
                                <div class="flex justify-end gap-3 border-t pt-4">
                                    <button type="button" onclick="closeCatatanCreateModal()"
                                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</button>
                                    <button type="submit" {{ $anggarans->isEmpty() ? 'disabled' : '' }}
                                        class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm
                                        font-semibold text-white shadow-sm hover:bg-blue-700 disabled:cursor-not-allowed
                                        disabled:opacity-50">
                                        <i class="fa fa-save"></i>
                                        Simpan Catatan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="hidden p-6 space-y-4">
                        @forelse ($catatans as $catatan)
                        <div x-data="{ editOpen: false }"
                            class="flex flex-col sm:flex-row gap-4 p-4 border border-gray-100 rounded-xl hover:shadow-md transition-all duration-200 bg-white">

                            {{-- KONTEN UTAMA CATATAN --}}
                            <div class="flex-1 min-w-0 flex flex-col justify-between">
                                <div>
                                    {{-- Header Badge & Tanggal --}}
                                    <div class="flex flex-wrap items-center gap-2 mb-2">
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
                                            TW {{ $catatan->tw }}
                                        </span>

                                        @if ($catatan->is_tl)
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                            <i class="fa fa-check-circle mr-1"></i> Sudah di-TL
                                        </span>
                                        @else
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">
                                            <i class="fa fa-clock mr-1"></i> Belum di-TL
                                        </span>
                                        @endif

                                        <span class="text-xs text-gray-400 ml-auto">
                                            {{ optional($catatan->created_at)->translatedFormat('d M Y, H:i') }}
                                        </span>
                                    </div>
                                    <p class="mb-2 text-xs font-semibold text-indigo-700">
                                        {{ $catatan->anggaran?->nama_anggaran }} · {{ $catatan->anggaran?->tahun }}
                                    </p>

                                    {{-- Isi Teks Catatan --}}
                                    <p
                                        class="text-sm text-gray-700 whitespace-pre-line break-words leading-relaxed mb-3">
                                        {{ $catatan->catatan }}</p>

                                    @php
                                    $lampiranPaths = $catatan->lampirans->pluck('file_path');
                                    if ($catatan->file_path) {
                                    $lampiranPaths->prepend($catatan->file_path);
                                    }
                                    @endphp
                                    @if ($lampiranPaths->isNotEmpty())
                                    <div class="mb-3 flex flex-wrap gap-3">
                                        @foreach ($lampiranPaths as $path)
                                        @php
                                        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                                        $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp']);
                                        @endphp
                                        <a href="{{ asset('storage/'.$path) }}" target="_blank" rel="noopener"
                                            class="flex h-24 w-24 items-center justify-center overflow-hidden rounded-xl border border-gray-200 bg-gray-50">
                                            @if ($isImage)
                                            <img src="{{ asset('storage/'.$path) }}" alt="Lampiran catatan"
                                                class="h-full w-full object-cover">
                                            @else
                                            <span
                                                class="flex flex-col items-center gap-1 text-xs font-bold uppercase text-blue-600">
                                                <i class="fa fa-file-pdf text-2xl"></i>{{ $ext }}
                                            </span>
                                            @endif
                                        </a>
                                        @endforeach
                                    </div>
                                    @endif
                                </div>

                                {{-- Footer Aksi (Tombol TL & Hapus Sejajar) --}}
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-gray-50 mt-auto">
                                    <form action="{{ route('catatan.toggle-tl', $catatan) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="text-xs font-bold inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition {{ $catatan->is_tl ? 'bg-amber-50 text-amber-700 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                            <i class="fa fa-sync-alt"></i>
                                            {{ $catatan->is_tl ? 'Tandai Belum di-TL' : 'Tandai Sudah di-TL' }}
                                        </button>
                                    </form>

                                    <button type="button" @click="editOpen = true"
                                        class="text-xs font-semibold text-blue-700 hover:text-blue-900">
                                        <i class="fa fa-edit mr-1"></i> Edit
                                    </button>

                                    <form action="{{ route('catatan.destroy', $catatan->id) }}" method="POST"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus catatan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="text-xs text-red-500 hover:text-red-700 hover:bg-red-50 px-2.5 py-1.5 rounded-lg font-semibold inline-flex items-center gap-1 transition">
                                            <i class="fa fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div x-show="editOpen" x-cloak @keydown.escape.window="editOpen = false"
                                class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true"
                                aria-labelledby="edit-catatan-title-{{ $catatan->id }}">
                                <div class="flex min-h-screen items-center justify-center px-4 py-8">
                                    <div class="fixed inset-0 bg-gray-900/60" @click="editOpen = false"></div>
                                    <div class="relative z-10 w-full max-w-2xl rounded-xl bg-white p-6 shadow-2xl">
                                        <div class="mb-5 flex items-center justify-between">
                                            <h3 id="edit-catatan-title-{{ $catatan->id }}"
                                                class="text-lg font-bold text-gray-900">
                                                Edit Catatan
                                            </h3>
                                            <button type="button" @click="editOpen = false"
                                                class="rounded-lg px-2 py-1 text-gray-500 hover:bg-gray-100 hover:text-gray-800"
                                                aria-label="Tutup modal">✕</button>
                                        </div>
                                        @if ($catatan->file_path || $catatan->lampirans->isNotEmpty())
                                        <div class="mb-4 space-y-2">
                                            <h4 class="text-sm font-semibold text-gray-700">Lampiran saat ini</h4>
                                            @if ($catatan->file_path)
                                            <div class="flex items-center justify-between gap-3 rounded-lg border p-3">
                                                <a href="{{ asset('storage/'.$catatan->file_path) }}" target="_blank"
                                                    rel="noopener"
                                                    class="truncate text-sm text-blue-700 hover:underline">
                                                    {{ basename($catatan->file_path) }}
                                                </a>
                                                <form action="{{ route('catatan.lampiran-lama.destroy', $catatan) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('Hapus lampiran ini? Berkas akan dihapus permanen.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">
                                                        <i class="fa fa-trash mr-1"></i> Hapus
                                                    </button>
                                                </form>
                                            </div>
                                            @endif
                                            @foreach ($catatan->lampirans as $lampiran)
                                            <div class="flex items-center justify-between gap-3 rounded-lg border p-3">
                                                <a href="{{ asset('storage/'.$lampiran->file_path) }}" target="_blank"
                                                    rel="noopener"
                                                    class="truncate text-sm text-blue-700 hover:underline">
                                                    {{ basename($lampiran->file_path) }}
                                                </a>
                                                <form
                                                    action="{{ route('catatan.lampiran.destroy', [$catatan, $lampiran]) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('Hapus lampiran ini? Berkas akan dihapus permanen.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">
                                                        <i class="fa fa-trash mr-1"></i> Hapus
                                                    </button>
                                                </form>
                                            </div>
                                            @endforeach
                                        </div>
                                        @endif
                                        <form action="{{ route('catatan.update', $catatan) }}" method="POST"
                                            enctype="multipart/form-data" class="space-y-4">
                                            @csrf
                                            @method('PATCH')
                                            <div>
                                                <label class="mb-1 block text-sm font-semibold text-gray-700">Tahun
                                                    anggaran</label>
                                                <select name="anggaran_id" required
                                                    class="block w-full rounded-lg border-gray-300 text-sm">
                                                    @foreach ($anggarans as $pilihanAnggaran)
                                                    <option value="{{ $pilihanAnggaran->id }}" {{ (int) $catatan->
                                                        anggaran_id === (int) $pilihanAnggaran->id ? 'selected' : '' }}>
                                                        {{ $pilihanAnggaran->nama_anggaran }} · {{
                                                        $pilihanAnggaran->tahun }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-sm font-semibold text-gray-700">Isi
                                                    catatan</label>
                                                <textarea name="catatan" rows="4" required
                                                    class="block w-full rounded-lg border-gray-300 text-sm">{{ $catatan->catatan }}</textarea>
                                            </div>
                                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                                <input type="checkbox" name="is_tl" value="1" {{ $catatan->is_tl ?
                                                'checked' : '' }}>
                                                Tandai sebagai Tindak Lanjut
                                            </label>
                                            <div>
                                                <label class="mb-1 block text-sm font-semibold text-gray-700">Tambah
                                                    lampiran</label>
                                                <input type="file" name="files[]" multiple
                                                    accept="image/png,image/jpeg,image/webp,application/pdf"
                                                    class="block w-full text-sm text-gray-600">
                                                <p class="mt-1 text-xs text-gray-500">PDF atau gambar JPG, PNG, WEBP;
                                                    maksimal 5 MB per berkas.</p>
                                                @error('files.*')
                                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div class="flex justify-end gap-3 border-t pt-4">
                                                <button type="button" @click="editOpen = false"
                                                    class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                                    Batal
                                                </button>
                                                <button type="submit"
                                                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                                    Simpan Perubahan
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-12 text-gray-400">
                            <i class="fa fa-inbox text-3xl mb-2"></i>
                            <p class="text-sm">Belum ada catatan untuk periode ini.</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @if($errors->any())
            openCatatanCreateModal();
            @endif

            if (!window.jQuery || !jQuery.fn.DataTable) {
                return;
            }

            const table = jQuery('#catatan-table').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                ajax: {
                    url: "{{ route('catatan.data') }}",
                    data: function (params) {
                        params.anggaran = document.getElementById('filter-anggaran')?.value || 'semua';
                        params.tw = document.getElementById('filter-tw')?.value || 'semua';
                    }
                },
                drawCallback: function () {
                    const rows = this.api().rows({ page: 'current' }).nodes().toArray();
                    rows.forEach(function (row) {
                        row.querySelectorAll('td.col-status, td.col-tw').forEach(function (cell) {
                            if (cell.querySelector('a, button, form, input')) return;
                            const text = cell.textContent.trim();
                            if (!text) return;
                            const chip = document.createElement('span');
                            chip.className = 'ct-chip';
                            if (cell.classList.contains('col-status')) {
                                chip.classList.add(/belum/i.test(text) ? 'ct-wait' : 'ct-ok');
                            }
                            chip.textContent = text;
                            cell.replaceChildren(chip);
                        });
                        row.querySelectorAll('td.col-action :is(a, button)').forEach(function (el) {
                            if (/hapus|trash|delete/i.test(el.outerHTML)) el.classList.add('ct-danger');
                        });
                    });
                },
                dom: '<"catatan-bar"lf>r<"catatan-scroll"t><"catatan-bar"ip>',
                autoWidth: false,
                searchDelay: 400,
                pageLength: 25,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                order: [[6, 'desc']],
                columns: [
                    { data: 'tw', orderable: true, searchable: false, className: 'col-tw col-nowrap', responsivePriority: 3 },
                    { data: 'judul', orderable: true, searchable: true, className: 'col-judul', responsivePriority: 1 },
                    { data: 'anggaran', orderable: true, searchable: true, responsivePriority: 4 },
                    { data: 'catatan', orderable: true, searchable: true, className: 'col-catatan', responsivePriority: 2 },
                    { data: 'lampiran', orderable: false, searchable: false, responsivePriority: 7 },
                    { data: 'status', orderable: true, searchable: false, className: 'col-status col-nowrap', responsivePriority: 5 },
                    { data: 'created_at', orderable: true, searchable: false, className: 'col-nowrap', responsivePriority: 6 },
                    { data: 'action', orderable: false, searchable: false, className: 'col-action col-nowrap', responsivePriority: 1 }
                ],
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json',
                    search: '',
                    searchPlaceholder: 'Cari judul, isi, atau anggaran'
                }
            });

            document.getElementById('filter-anggaran')?.addEventListener('change', () => table.ajax.reload());
            document.getElementById('filter-tw')?.addEventListener('change', () => table.ajax.reload());
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            closeCatatanEdit();
            closeCatatanDetail();
            closeCatatanCreateModal();
        });

        function openCatatanEdit(button) {
            const data = JSON.parse(button.dataset.catatan || '{}');
            const lampirans = JSON.parse(button.dataset.lampirans || '[]');
            const modal = document.getElementById('catatan-edit-modal');
            const form = document.getElementById('catatan-edit-form');

            form.action = "{{ url('/catatan') }}/" + data.id;
            document.getElementById('catatan-edit-anggaran').value = data.anggaran_id;
            document.getElementById('catatan-edit-judul').value = data.judul || '';
            document.getElementById('catatan-edit-text').value = data.catatan;
            document.getElementById('catatan-edit-tl').checked = !!data.is_tl;

            const lampiranContainer = document.getElementById('catatan-edit-lampirans');
            lampiranContainer.innerHTML = '';
            if (lampirans.length) {
                const heading = document.createElement('h4');
                heading.className = 'text-sm font-semibold text-gray-700';
                heading.textContent = 'Lampiran saat ini';
                lampiranContainer.appendChild(heading);

                lampirans.forEach(function (lampiran) {
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between gap-3 rounded-lg border p-3';
                    row.innerHTML =
                        '<a href="' + lampiran.url + '" target="_blank" rel="noopener" class="truncate text-sm text-blue-700 hover:underline">'
                        + lampiran.name
                        + '</a>'
                        + (lampiran.delete_url
                            ? '<form action="' + lampiran.delete_url + '" method="POST" onsubmit="return confirm(\'Hapus lampiran ini? Berkas akan dihapus permanen.\');">'
                            + '<input type="hidden" name="_token" value="{{ csrf_token() }}">'
                            + '<input type="hidden" name="_method" value="DELETE">'
                            + '<button type="submit" class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>'
                            + '</form>'
                            : '');
                    lampiranContainer.appendChild(row);
                });
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeCatatanEdit() {
            const modal = document.getElementById('catatan-edit-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openCatatanDetail(button) {
            const data = JSON.parse(button.dataset.catatan || '{}');
            const lampirans = JSON.parse(button.dataset.lampirans || '[]');
            const modal = document.getElementById('catatan-detail-modal');
            const anggaranSelect = document.getElementById('catatan-edit-anggaran');
            const selectedOption = anggaranSelect
                ? anggaranSelect.querySelector('option[value="' + data.anggaran_id + '"]')
                : null;

            document.getElementById('catatan-detail-judul').textContent = data.judul || 'Catatan';
            document.getElementById('catatan-detail-anggaran').textContent = selectedOption?.textContent.trim() || '-';
            document.getElementById('catatan-detail-tw').textContent = data.tw ? 'Triwulan ' + data.tw : '-';

            const status = document.getElementById('catatan-detail-status');
            status.textContent = data.is_tl ? 'Sudah di-TL' : 'Belum di-TL';
            status.className = 'mt-1 text-sm font-bold ' + (data.is_tl ? 'text-emerald-700' : 'text-amber-700');
            document.getElementById('catatan-detail-text').textContent = data.catatan || '-';

            const container = document.getElementById('catatan-detail-lampirans');
            container.innerHTML = '';
            if (!lampirans.length) {
                container.innerHTML = '<span class="text-sm text-gray-400">Tidak ada lampiran</span>';
            } else {
                lampirans.forEach(function (lampiran) {
                    const extension = (lampiran.name.split('.').pop() || '').toLowerCase();
                    const isImage = ['jpg', 'jpeg', 'png', 'webp'].includes(extension);
                    const icon = isImage
                        ? '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"></rect><circle cx="8.5" cy="9" r="1.5"></circle><path d="M21 15l-5-5L5 20"></path></svg>'
                        : '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"></path><path d="M14 2v6h6M8 15h8M8 18h5"></path></svg>';
                    const link = document.createElement('a');
                    link.href = lampiran.url;
                    link.target = '_blank';
                    link.rel = 'noopener';
                    link.title = lampiran.name;
                    link.className = 'inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 bg-gray-50 text-blue-600 transition hover:border-blue-200 hover:bg-blue-50';
                    link.innerHTML = icon;
                    container.appendChild(link);
                });
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeCatatanDetail() {
            const modal = document.getElementById('catatan-detail-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openCatatanCreateModal() {
            const modal = document.getElementById('catatan-create-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.getElementById('create-catatan-judul')?.focus();
        }

        function closeCatatanCreateModal() {
            const modal = document.getElementById('catatan-create-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</x-app-layout>