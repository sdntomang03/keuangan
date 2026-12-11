<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center gap-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-600 dark:text-indigo-400">
                    Administrasi Sekolah
                </p>
                <h2 class="mt-1 font-bold text-2xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Pengaturan Instansi') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Kelola profil sekolah, alamat, anggaran aktif, dan informasi pejabat.
                </p>
            </div>
            <a href="{{ route('sekolah.pembulatan', ['tahun' => $tahunAktif]) }}"
                class="group inline-flex w-full sm:w-auto items-center justify-between gap-4 rounded-2xl border border-indigo-200 dark:border-indigo-800 bg-white dark:bg-gray-800 px-4 py-3 shadow-sm hover:border-indigo-400 dark:hover:border-indigo-600 hover:shadow-md transition">
                <span class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-sm">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 7h16M4 12h16M4 17h16M8 4v6m8 4v6" />
                        </svg>
                    </span>
                    <span class="text-left">
                        <span class="block text-sm font-bold text-gray-900 dark:text-gray-100">Atur Pembulatan Harga</span>
                        <span class="block mt-0.5 text-xs text-gray-500 dark:text-gray-400">Atur per tahun dan jenis anggaran</span>
                    </span>
                </span>
                <svg class="w-4 h-4 text-indigo-500 transition-transform group-hover:translate-x-1" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>
    </x-slot>

    <div class="min-h-screen bg-gray-50/70 dark:bg-gray-950/30 py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50 dark:bg-emerald-950/40 p-4 text-sm text-emerald-800 dark:text-emerald-200">
                    <svg class="w-5 h-5 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-6 rounded-xl border border-red-200 dark:border-red-900 bg-red-50 dark:bg-red-950/40 p-4 text-sm text-red-800 dark:text-red-200">
                    <p class="font-bold mb-1">Pengaturan belum dapat disimpan.</p>
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form action="{{ route('sekolah.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div
                    class="mb-6 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
                    <div class="flex items-center gap-3 px-5 sm:px-7 py-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4">
                                </path>
                            </svg>
                        </span>
                        <div>
                            <h3 class="font-bold text-gray-900 dark:text-gray-100">Identitas Sekolah</h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Informasi dasar dan kontak resmi instansi.</p>
                        </div>
                    </div>

                    <div class="p-5 sm:p-7 grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <div
                            class="lg:col-span-4 flex flex-col items-center justify-center p-6 border border-dashed border-gray-300 dark:border-gray-600 rounded-2xl bg-gray-50 dark:bg-gray-900/50">
                            <label for="logo-input" class="block text-sm font-bold text-gray-800 dark:text-gray-200 mb-4 text-center">
                                Logo Instansi
                            </label>

                            <div class="mb-4 flex justify-center w-full">
                                @if(isset($setting) && $setting->logo)
                                <img id="preview-logo" src="{{ asset('storage/' . $setting->logo) }}"
                                    alt="Logo Tersimpan"
                                    class="w-32 h-32 object-contain rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm bg-white p-2">
                                @else
                                <img id="preview-logo" src="#" alt="Preview Logo"
                                    class="hidden w-32 h-32 object-contain rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm bg-white p-2">
                                @endif
                            </div>

                            <input type="file" name="logo" id="logo-input" accept="image/*"
                                onchange="previewImage(this)"
                                class="w-full text-sm text-gray-600 dark:text-gray-300 file:mr-3 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-100 file:text-indigo-700 hover:file:bg-indigo-200 dark:file:bg-indigo-950 dark:file:text-indigo-300 cursor-pointer">
                            <p class="mt-3 text-center text-xs text-gray-500 dark:text-gray-400">PNG/JPG, maksimal 2 MB.</p>
                        </div>

                        <div class="lg:col-span-8 grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Nama Sekolah</label>
                                <input type="text" name="nama_sekolah" value="{{ $setting->nama_sekolah ?? '' }}"
                                    required
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                            </div>

                            <div>
                                <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">NPSN</label>
                                <input type="text" name="npsn" value="{{ $setting->npsn ?? '' }}"
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                            </div>

                            <div>
                                <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Suku Dinas
                                    (Sudin)</label>
                                <select name="sudin" required
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">-- Pilih Suku Dinas --</option>
                                    @foreach($sudins as $sudin)
                                    <option value="{{ $sudin->id }}" {{ ($setting->sudin ?? '') == $sudin->id ?
                                        'selected' : '' }}>{{ $sudin->nama }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Email
                                    Sekolah</label>
                                <input type="email" name="email" value="{{ $setting->email ?? '' }}"
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                            </div>

                            <div>
                                <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">No. Telepon</label>
                                <input type="text" name="telp" value="{{ $setting->telp ?? '' }}"
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    class="mb-6 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 sm:px-7 py-4 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-300 flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z">
                                </path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-bold text-gray-900 dark:text-gray-100">Alamat dan Lokasi</h3>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Alamat resmi dan titik koordinat sekolah.</p>
                            </div>
                        </div>
                        <button type="button" onclick="getLocation()"
                            class="inline-flex items-center justify-center gap-2 text-xs bg-white dark:bg-gray-900 text-rose-700 dark:text-rose-300 px-4 py-2.5 rounded-xl hover:bg-rose-600 hover:text-white transition-all font-bold shadow-sm border border-rose-200 dark:border-rose-900">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 21s7-4.35 7-11a7 7 0 10-14 0c0 6.65 7 11 7 11z" />
                                <circle cx="12" cy="10" r="2" stroke-width="2" />
                            </svg>
                            Ambil lokasi GPS
                        </button>
                    </div>

                    <div
                        class="p-5 sm:p-7 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                        <div class="md:col-span-2 lg:col-span-4">
                            <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Alamat Lengkap</label>
                            <input type="text" name="alamat" value="{{ $setting->alamat ?? '' }}"
                                class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Kelurahan</label>
                            <input type="text" name="kelurahan" value="{{ $setting->kelurahan ?? '' }}"
                                class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Kecamatan</label>
                            <input type="text" name="kecamatan" value="{{ $setting->kecamatan ?? '' }}"
                                class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Kota/Kabupaten</label>
                            <input type="text" name="kota" value="{{ $setting->kota ?? '' }}"
                                class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Kode Pos</label>
                            <input type="text" name="kodepos" value="{{ $setting->kodepos ?? '' }}"
                                class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div class="md:col-span-1 lg:col-span-2">
                            <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Latitude</label>
                            <input type="text" id="lat" name="latitude" value="{{ $setting->latitude ?? '' }}"
                                class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 font-mono text-indigo-700 dark:text-indigo-300 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div class="md:col-span-1 lg:col-span-2">
                            <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Longitude</label>
                            <input type="text" id="lng" name="longitude" value="{{ $setting->longitude ?? '' }}"
                                class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 font-mono text-indigo-700 dark:text-indigo-300 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>
                </div>

                <div
                    class="mb-6 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
                    <div class="flex items-center gap-3 px-5 sm:px-7 py-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-300 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                </path>
                            </svg>
                        </span>
                        <div>
                            <h3 class="font-bold text-gray-900 dark:text-gray-100">Pengaturan Anggaran dan Surat</h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Tentukan konteks aktif yang digunakan pada transaksi.</p>
                        </div>
                    </div>

                    <div class="p-5 sm:p-7 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        <div>
                            <label for="anggaran_id_aktif" class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Anggaran Aktif</label>
                            <select name="anggaran_id_aktif" required id="anggaran_id_aktif"
                                data-pejabat-url="{{ route('sekolah.pejabat', ['anggaran' => 0]) }}"
                                class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">-- Pilih Anggaran --</option>
                                @foreach($anggarans as $anggaran)
                                <option value="{{ $anggaran->id }}" data-tahun="{{ $anggaran->tahun }}" {{ $anggaran->
                                    is_aktif ? 'selected' : '' }}>
                                    {{ $anggaran->tahun }} - {{ strtoupper($anggaran->singkatan) }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Triwulan Aktif</label>
                            <select name="triwulan_aktif" required
                                class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                                @for($tw = 1; $tw <= 4; $tw++) <option value="{{ $tw }}" {{ ($setting->triwulan_aktif ??
                                    '') == $tw ? 'selected' : '' }}>Triwulan {{ $tw }}</option>
                                    @endfor
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Format Penomoran
                                Surat</label>
                            <div class="flex items-stretch">
                                <input type="text" name="nomor_surat" value="{{ $setting->nomor_surat ?? '001' }}"
                                    placeholder="001"
                                    class="w-20 rounded-l-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500 text-center font-mono border-r-0">
                                <div
                                    class="flex items-center bg-gray-100 dark:bg-gray-700 border-y border-gray-300 dark:border-gray-600 px-3 text-gray-500 dark:text-gray-300 font-mono">
                                    /</div>
                                <input type="text" name="kode_surat" value="{{ $setting->kode_surat ?? 'UD.02.02' }}"
                                    placeholder="UD.02.02"
                                    class="flex-1 w-full rounded-r-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500 font-mono">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid w-full grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 mb-8">
                    <div class="col-span-1 md:col-span-2 xl:col-span-3">
                        <div
                            class="flex flex-col sm:flex-row sm:items-center gap-3 w-full rounded-2xl border border-indigo-200 dark:border-indigo-900 bg-indigo-50 dark:bg-indigo-950/40 px-5 py-4 text-sm text-indigo-900 dark:text-indigo-200">
                            <span class="w-10 h-10 shrink-0 rounded-xl bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-300 flex items-center justify-center">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                            <span>
                                <strong id="tahun-pejabat-label" class="block">Pejabat untuk Tahun Anggaran {{ $tahunAktif ?? '-' }}</strong>
                                <span class="block mt-0.5 text-indigo-800 dark:text-indigo-300">
                                    Data kepala sekolah dan bendahara disimpan sesuai tahun anggaran yang dipilih.
                                </span>
                            </span>
                        </div>
                    </div>
                    <div
                        class="col-span-1 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm">
                        <h3
                            class="text-sm font-bold text-gray-900 dark:text-gray-100 mb-4 flex items-center border-b border-gray-100 dark:border-gray-700 pb-3">
                            <svg class="w-5 h-5 mr-2 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            Kepala Sekolah
                        </h3>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Nama Lengkap</label>
                                <input type="text" name="nama_kepala_sekolah" id="nama_kepala_sekolah"
                                    value="{{ $setting->nama_kepala_sekolah ?? '' }}" required
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                            <div>
                                <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">NIP</label>
                                <input type="text" name="nip_kepala_sekolah" id="nip_kepala_sekolah"
                                    value="{{ $setting->nip_kepala_sekolah ?? '' }}" required
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500 font-mono">
                            </div>
                        </div>
                    </div>

                    <div
                        class="col-span-1 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm">
                        <h3
                            class="text-sm font-bold text-gray-900 dark:text-gray-100 mb-4 flex items-center border-b border-gray-100 dark:border-gray-700 pb-3">
                            <svg class="w-5 h-5 mr-2 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            Bendahara
                        </h3>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Nama Lengkap</label>
                                <input type="text" name="nama_bendahara" value="{{ $setting->nama_bendahara ?? '' }}"
                                    id="nama_bendahara" required
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-emerald-500 focus:border-emerald-500">
                            </div>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">NIP</label>
                                    <input type="text" name="nip_bendahara" value="{{ $setting->nip_bendahara ?? '' }}"
                                        id="nip_bendahara" required
                                        class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-emerald-500 focus:border-emerald-500 font-mono">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Bank</label>
                                    <input type="text" name="bank_bendahara" id="bank_bendahara"
                                        value="{{ $setting->bank_bendahara ?? '' }}" required
                                        class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-emerald-500 focus:border-emerald-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">No.
                                        Rekening</label>
                                    <input type="text" name="no_rekening" value="{{ $setting->no_rekening ?? '' }}"
                                        id="no_rekening" required
                                        class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-emerald-500 focus:border-emerald-500 font-mono">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        class="col-span-1 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm">
                        <h3
                            class="text-sm font-bold text-gray-900 dark:text-gray-100 mb-4 flex items-center border-b border-gray-100 dark:border-gray-700 pb-3">
                            <svg class="w-5 h-5 mr-2 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                            Pengurus Barang
                        </h3>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">Nama Lengkap</label>
                                <input type="text" name="nama_pengurus_barang"
                                    value="{{ $setting->nama_pengurus_barang ?? '' }}" required
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-bold tracking-wide text-gray-600 dark:text-gray-300 uppercase mb-1.5">NIP</label>
                                <input type="text" name="nip_pengurus_barang"
                                    value="{{ $setting->nip_pengurus_barang ?? '' }}" required
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-blue-500 focus:border-blue-500 font-mono">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sticky bottom-3 z-10">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white/95 dark:bg-gray-800/95 backdrop-blur-md shadow-lg px-4 sm:px-6 py-3">
                        <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                            Pastikan data sudah benar sebelum disimpan.
                        </p>
                        <button type="submit"
                            class="inline-flex w-full sm:w-auto justify-center items-center gap-2 bg-indigo-600 hover:bg-indigo-700 focus:ring-4 focus:ring-indigo-300 dark:focus:ring-indigo-900 text-white font-bold py-2.5 px-6 rounded-xl transition-all shadow-sm">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Simpan Pengaturan
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </div>

    <script>
        const anggaranAktifSelect = document.getElementById('anggaran_id_aktif');

        if (anggaranAktifSelect) {
            anggaranAktifSelect.addEventListener('change', async function () {
                const anggaranId = this.value;
                if (!anggaranId) {
                    return;
                }

                const selectedOption = this.options[this.selectedIndex];
                const tahun = selectedOption.dataset.tahun;
                document.getElementById('tahun-pejabat-label').textContent =
                    `Pejabat untuk Tahun Anggaran ${tahun}.`;

                const urlTemplate = this.dataset.pejabatUrl;
                const url = urlTemplate.replace('/0', `/${anggaranId}`);

                try {
                    const response = await fetch(url, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    if (!response.ok) {
                        throw new Error('Gagal mengambil data pejabat');
                    }

                    const data = await response.json();

                    document.getElementById('nama_kepala_sekolah').value =
                        data.kepala_sekolah.nama || '';
                    document.getElementById('nip_kepala_sekolah').value =
                        data.kepala_sekolah.nip || '';
                    document.getElementById('nama_bendahara').value =
                        data.bendahara.nama || '';
                    document.getElementById('nip_bendahara').value =
                        data.bendahara.nip || '';
                    document.getElementById('bank_bendahara').value =
                        data.bendahara.bank || '';
                    document.getElementById('no_rekening').value =
                        data.bendahara.no_rekening || '';

                    const pejabatBelumTersedia =
                        !data.kepala_sekolah.nama ||
                        !data.bendahara.nama ||
                        !data.bendahara.bank ||
                        !data.bendahara.no_rekening;

                    Swal.fire({
                        icon: pejabatBelumTersedia ? 'warning' : 'info',
                        title: `Tahun anggaran berubah menjadi ${data.tahun}`,
                        html: pejabatBelumTersedia
                            ? '<b>Silakan cek dan lengkapi nama/NIP pejabat serta bank dan nomor rekening bendahara</b> untuk tahun anggaran ini sebelum menyimpan.'
                            : 'Silakan <b>cek nama kepala sekolah, bendahara, bank, dan nomor rekening</b> pada input sebelum menyimpan.',
                        confirmButtonText: 'Saya Cek',
                        confirmButtonColor: '#4f46e5'
                    });
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal mengambil data pejabat',
                        text: 'Silakan cek kembali pilihan tahun anggaran.',
                        confirmButtonText: 'Tutup'
                    });
                }
            });
        }

        function previewImage(input) {
            const preview = document.getElementById('preview-logo');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function getLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    document.getElementById('lat').value = position.coords.latitude;
                    document.getElementById('lng').value = position.coords.longitude;
                    alert("Lokasi berhasil diambil!");
                }, function(error) {
                    alert("Gagal mengambil lokasi. Pastikan izin GPS aktif.");
                });
            } else {
                alert("Browser Anda tidak mendukung Geolocation.");
            }
        }
    </script>
</x-app-layout>
