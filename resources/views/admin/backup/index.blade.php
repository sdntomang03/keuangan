<x-app-layout>
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-2xl font-black uppercase tracking-tight text-slate-800 dark:text-white">Backup Data</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Unduh data Belanja, Persuratan, dan Ekskul dalam satu arsip ZIP berdasarkan periode.
            </p>
        </div>

        @if(session('error'))
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-semibold text-red-700 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200">
            {{ session('error') }}
        </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <form action="{{ route('admin.backup.download') }}" method="POST" class="p-6 sm:p-8">
                @csrf
                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label for="sekolah_id" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-200">Sekolah</label>
                        <select id="sekolah_id" name="sekolah_id" required
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                            <option value="">Pilih Sekolah</option>
                            @foreach($sekolahs as $sekolah)
                            <option value="{{ $sekolah->id }}">{{ $sekolah->nama_sekolah }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tahun" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-200">Tahun Anggaran</label>
                        <select id="tahun" name="tahun" required
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                            @foreach(($tahunTersedia->isNotEmpty() ? $tahunTersedia : collect([(int) date('Y')])) as $tahun)
                            <option value="{{ $tahun }}" {{ $loop->first ? 'selected' : '' }}>{{ $tahun }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="periode" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-200">Periode Backup</label>
                        <select id="periode" name="periode" required
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                            <option value="setahun">1 Tahun (Januari - Desember)</option>
                            <option value="triwulan_1">Triwulan 1 (Januari - Maret)</option>
                            <option value="triwulan_2">Triwulan 2 (April - Juni)</option>
                            <option value="triwulan_3">Triwulan 3 (Juli - September)</option>
                            <option value="triwulan_4">Triwulan 4 (Oktober - Desember)</option>
                        </select>
                    </div>
                </div>

                <fieldset class="mt-8">
                    <legend class="mb-3 text-sm font-bold text-slate-700 dark:text-slate-200">Modul Data</legend>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach([
                            'belanja' => ['Belanja', 'Data transaksi belanja beserta rincian terkait.'],
                            'persuratan' => ['Persuratan', 'Data surat dan kaitannya dengan belanja.'],
                            'ekskul' => ['Ekskul', 'Ekskul, laporan kegiatan, foto, dan SPJ.'],
                        ] as $key => $module)
                        <label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-4 hover:border-indigo-300 dark:border-slate-600 dark:hover:border-indigo-500">
                            <input type="checkbox" name="modules[]" value="{{ $key }}" checked
                                class="mt-1 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span>
                                <span class="block font-bold text-slate-800 dark:text-slate-100">{{ $module[0] }}</span>
                                <span class="mt-1 block text-xs leading-5 text-slate-500 dark:text-slate-400">{{ $module[1] }}</span>
                            </span>
                        </label>
                        @endforeach
                    </div>
                    @error('modules')
                    <p class="mt-2 text-sm font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div class="mt-8 flex justify-end border-t border-slate-100 pt-6 dark:border-slate-700">
                    <button type="submit"
                        class="inline-flex items-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-indigo-700">
                        Buat & Unduh Backup
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-6 rounded-2xl border border-sky-200 bg-sky-50 p-6 shadow-sm dark:border-sky-800 dark:bg-sky-900/20 sm:p-8">
            <h2 class="text-lg font-black text-slate-800 dark:text-white">Download Dokumentasi Foto SPJ</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Pilih sekolah, tahun, dan periode untuk mengunduh gambar dokumentasi SPJ dalam satu ZIP.</p>
            <form action="{{ route('admin.backup.photos') }}" method="POST" class="mt-5 grid gap-4 md:grid-cols-3">
                @csrf
                <select name="sekolah_id" required
                    class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                    <option value="">Pilih Sekolah</option>
                    @foreach($sekolahs as $sekolah)
                    <option value="{{ $sekolah->id }}">{{ $sekolah->nama_sekolah }}</option>
                    @endforeach
                </select>
                <select name="tahun" required
                    class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                    @foreach(($tahunTersedia->isNotEmpty() ? $tahunTersedia : collect([(int) date('Y')])) as $tahun)
                    <option value="{{ $tahun }}">{{ $tahun }}</option>
                    @endforeach
                </select>
                <select name="periode" required
                    class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                    <option value="setahun">1 Tahun</option>
                    <option value="triwulan_1">Triwulan 1</option>
                    <option value="triwulan_2">Triwulan 2</option>
                    <option value="triwulan_3">Triwulan 3</option>
                    <option value="triwulan_4">Triwulan 4</option>
                </select>
                <div class="md:col-span-3 flex justify-end">
                    <button type="submit" class="rounded-lg bg-sky-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-sky-700">Unduh Foto SPJ</button>
                </div>
            </form>
        </div>

        <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-6 shadow-sm dark:border-amber-800 dark:bg-amber-900/20 sm:p-8">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-black text-slate-800 dark:text-white">Backup Database</h2>
                    <p class="mt-1 max-w-2xl text-sm text-slate-600 dark:text-slate-300">
                        Membuat dump database fisik terbaru lalu mengunduhnya sebagai arsip ZIP. Proses ini khusus administrator.
                    </p>
                </div>
                <form action="{{ route('admin.backup.database') }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-amber-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-amber-700">
                        Buat & Unduh Database
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
