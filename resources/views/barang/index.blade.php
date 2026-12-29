<x-app-layout>
    <div class="max-w-screen-2xl mx-auto py-8 px-4 sm:px-6 lg:px-8 min-h-screen space-y-6">

        {{-- Header & Flash Messages --}}
        <div>
            <h2 class="text-2xl font-bold text-slate-900 flex items-center">
                <span class="w-1.5 h-7 bg-indigo-600 rounded-full mr-3"></span>
                Manajemen Komponen Barang
            </h2>
            <p class="text-slate-500 font-medium mt-1 ml-4.5">
                Data barang dikelompokkan berdasarkan tahun. Gunakan filter tahun untuk mencari komponen.
            </p>
        </div>

        {{-- FORM IMPORT (JSON / EXCEL) --}}
        @role('admin')
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4 border-b border-slate-100 pb-3">
                <h3 class="text-lg font-bold text-slate-800">Import Data Barang</h3>
                <a href="{{ route('barang.template') }}"
                    class="inline-flex items-center px-4 py-2 bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 rounded-lg text-sm font-bold transition">
                    Unduh Template Import
                </a>
            </div>
            <p class="text-xs text-slate-500 mb-4">
                Import diproses di latar belakang. Pantau statusnya pada daftar di bawah.
            </p>

            <form action="{{ route('barang.import') }}" method="POST" enctype="multipart/form-data"
                class="flex flex-col md:flex-row items-end gap-4">
                @csrf
                <div class="w-full md:w-36">
                    <label for="tahun_import" class="block text-sm font-medium text-slate-700 mb-2">Tahun Barang</label>
                    <input id="tahun_import" type="number" name="tahun" min="1900" max="2100"
                        value="{{ date('Y') }}" required
                        class="w-full px-3 py-3 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-600 text-sm">
                </div>
                <div class="flex-1 w-full">
                    <label class="block text-sm font-medium text-slate-700 mb-2">Pilih File (JSON / XLSX / CSV)</label>
                    <label for="file_import"
                        class="flex items-center justify-center w-full px-4 py-3 border-2 border-slate-300 border-dashed rounded-xl cursor-pointer bg-slate-50 hover:bg-slate-100 transition relative">
                        <svg class="w-5 h-5 text-indigo-500 mr-2 shrink-0" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                        </svg>
                        <span id="file-text" class="text-sm font-medium text-slate-600 truncate">Pilih atau letakkan
                            file di sini...</span>
                        <input id="file_import" type="file" name="file_import" accept=".json,.xlsx,.xls,.csv" required
                            class="hidden" />
                    </label>
                </div>
                <button type="submit"
                    class="w-full md:w-auto px-6 py-3.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-sm transition flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    Mulai Import
                </button>
            </form>
        </div>
        @endrole

        @role('admin')
        @if($importBatches->isNotEmpty())
            <section class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-3">Status Import Barang</h3>
                <div class="space-y-3">
                    @foreach($importBatches as $batch)
                        <article data-import-batch data-status="{{ $batch->status }}"
                            data-status-url="{{ route('barang.import.status', $batch) }}"
                            class="border border-slate-200 rounded-xl p-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-slate-700">
                                    {{ $batch->file_name }} · Tahun {{ $batch->tahun }}
                                </span>
                                <span data-import-status-label class="text-xs font-bold text-indigo-700">
                                    @switch($batch->status)
                                        @case('queued') Menunggu antrean @break
                                        @case('processing') Sedang diproses @break
                                        @case('completed') Selesai @break
                                        @case('failed') Gagal @break
                                    @endswitch
                                </span>
                            </div>
                            <p data-import-error @if(!$batch->error) hidden @endif class="text-sm text-rose-700 mt-2">
                                {{ $batch->error }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
        @endrole

        @role('admin')
        @if($tahunList->isNotEmpty())
            <div class="bg-rose-50 border border-rose-200 rounded-xl p-4">
                <form action="{{ route('barang.destroy-year', ['tahun' => $tahunList->first()]) }}" method="POST"
                    class="flex flex-col sm:flex-row sm:items-end gap-3"
                    onsubmit="return confirm('Hapus seluruh barang pada tahun yang dipilih? Data yang dihapus tidak dapat dipulihkan.');">
                    @csrf
                    @method('DELETE')
                    <div class="flex-1">
                        <label for="tahun_hapus" class="block text-sm font-bold text-rose-800 mb-2">Hapus Semua Barang berdasarkan Tahun</label>
                        <select id="tahun_hapus" required
                            onchange="this.form.action = '{{ url('/barang/tahun') }}/' + this.value"
                            class="w-full sm:w-48 px-3 py-2.5 border border-rose-300 rounded-lg bg-white text-sm">
                            @foreach($tahunList as $tahun)
                                <option value="{{ $tahun }}">{{ $tahun }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit"
                        class="px-4 py-2.5 bg-rose-600 text-white rounded-lg text-sm font-bold hover:bg-rose-700">
                        Hapus Barang Tahun Terpilih
                    </button>
                </form>
            </div>
        @endif
        @endrole

        {{-- AREA PENCARIAN & TABEL --}}
        <div x-data="pencarianBarang()" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h3 class="text-lg font-bold text-slate-800 mb-4 border-b border-slate-100 pb-3">Filter & Pencarian Data
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">

                <!-- 1. Filter Nama Barang -->
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1.5">Nama Barang</label>
                    <input type="text" x-model="nama_barang" @input.debounce.500ms="cariData()"
                        placeholder="Ketik nama barang..."
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-600 focus:border-indigo-600 transition text-sm">
                </div>

                <!-- 2. Filter Kode Rekening (Searchable Select Custom) -->
                <div class="relative" @click.away="rekeningOpen = false">
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1.5">Kode Rekening</label>
                    <div class="relative">
                        <input type="text" x-model="rekeningSearch" @focus="rekeningOpen = true"
                            @input="rekeningOpen = true; kode_rekening = ''"
                            placeholder="Ketik untuk mencari rekening..."
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-600 focus:border-indigo-600 transition text-sm font-mono bg-white">

                        <!-- Tombol Clear -->
                        <button x-show="rekeningSearch !== ''"
                            @click="rekeningSearch = ''; kode_rekening = ''; cariData();" type="button"
                            class="absolute right-3 top-2.5 text-slate-400 hover:text-rose-500 transition"
                            style="display: none;">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Dropdown Options -->
                    <div x-show="rekeningOpen" style="display: none;" x-transition
                        class="absolute z-20 w-full mt-1 bg-white border border-slate-200 rounded-lg shadow-xl max-h-60 overflow-y-auto">
                        <template x-for="rek in filteredRekening" :key="rek.kode_rekening">
                            <div @click="pilihRekening(rek)"
                                class="px-4 py-2 hover:bg-indigo-50 cursor-pointer border-b border-slate-50 last:border-0 transition text-left">
                                <div class="font-mono text-xs font-bold text-indigo-600" x-text="rek.kode_rekening">
                                </div>
                                <div class="text-[11px] text-slate-600 truncate mt-0.5" x-text="rek.nama_rekening">
                                </div>
                            </div>
                        </template>
                        <div x-show="filteredRekening.length === 0"
                            class="px-4 py-3 text-xs text-slate-500 text-center">
                            Rekening tidak ditemukan.
                        </div>
                    </div>
                </div>

                <!-- 3. Filter Kategori -->
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1.5">Kategori</label>
                    <select x-model="kategori" @change="cariData()"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg bg-slate-50 focus:ring-2 focus:ring-indigo-600 transition text-sm">
                        <option value="">-- Semua Kategori --</option>
                        @foreach($kategoriList as $kat)
                        <option value="{{ $kat }}">{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1.5">Tahun</label>
                    <select x-model="tahun" @change="cariData()"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg bg-slate-50 focus:ring-2 focus:ring-indigo-600 transition text-sm">
                        <option value="">-- Semua Tahun --</option>
                        @foreach($tahunList as $tahun)
                            <option value="{{ $tahun }}">{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- 4. Filter Kode Belanja (Checklist) -->
                <div class="md:col-span-3">
                    <label
                        class="block text-xs font-bold text-slate-500 uppercase mb-2 border-t border-slate-100 pt-4">Pilih
                        Kode Belanja / Barang</label>
                    <div class="flex flex-wrap gap-2 max-h-32 overflow-y-auto p-1">
                        @foreach($kodeBelanjaList as $kb)
                        <label
                            class="inline-flex items-center cursor-pointer bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 hover:bg-indigo-50 hover:border-indigo-200 transition shadow-sm">
                            <input type="checkbox" value="{{ $kb }}" x-model="selectedKodeBelanja" @change="cariData()"
                                class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-600 cursor-pointer">
                            <span class="ml-2 text-xs font-bold text-slate-700 font-mono">{{ $kb }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Status Loading -->
            <div x-show="isLoading" style="display: none;" class="text-center py-12 text-slate-500">
                <svg class="animate-spin h-8 w-8 mx-auto mb-3 text-indigo-600" xmlns="http://www.w3.org/2000/svg"
                    fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                    </path>
                </svg>
                <p class="font-medium text-sm">Menyaring data...</p>
            </div>

            <!-- Hasil Pencarian -->
            <div x-show="!isLoading && hasil.length > 0" style="display: none;">
                <div class="overflow-x-auto border border-slate-200 rounded-xl max-h-[600px] custom-scrollbar">
                    <table class="w-full text-left text-sm whitespace-nowrap">
                        <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 sticky top-0 shadow-sm z-10">
                            <tr>
                                <th class="py-3 px-4 font-bold text-xs uppercase tracking-wider">Kode Rekening</th>
                                <th class="py-3 px-4 font-bold text-xs uppercase tracking-wider">Kode Belanja</th>
                                <th class="py-3 px-4 font-bold text-xs uppercase tracking-wider">ID Barang</th>
                                <th class="py-3 px-4 font-bold text-xs uppercase tracking-wider">Tahun</th>
                                <th class="py-3 px-4 font-bold text-xs uppercase tracking-wider">Kategori</th>
                                <th class="py-3 px-4 font-bold text-xs uppercase tracking-wider">Nama Barang & Satuan
                                </th>
                                <th class="py-3 px-4 font-bold text-xs uppercase tracking-wider text-right">Harga</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <template x-for="item in hasil" :key="`${item.id_barang}-${item.tahun}`">
                                <tr class="hover:bg-indigo-50/50 transition">
                                    <td class="py-3 px-4 font-mono text-xs text-indigo-600 font-bold"
                                        x-text="item.kode_rekening"></td>
                                    <td class="py-3 px-4 font-mono text-xs text-slate-600" x-text="item.kode_belanja">
                                    </td>
                                    <td class="py-3 px-4 font-mono text-xs text-slate-600" x-text="item.id_barang">
                                    </td>
                                    <td class="py-3 px-4 text-xs font-bold text-slate-700" x-text="item.tahun"></td>
                                    <td class="py-3 px-4">
                                    <span class="px-2 py-1 bg-slate-100 text-slate-600 rounded text-[11px] font-bold"
                                        x-text="item.kategori"></span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-800 whitespace-normal line-clamp-2"
                                            x-text="item.nama_barang"></div>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="text-[11px] text-slate-500">Satuan: <span
                                                    class="font-bold text-slate-700" x-text="item.satuan"></span></span>
                                            <span x-show="item.digunakan_rkas"
                                                class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded text-[10px] font-bold">RKAS</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <div class="font-bold text-slate-900">
                                            Rp <span
                                                x-text="new Intl.NumberFormat('id-ID').format(item.harga_barang)"></span>
                                        </div>
                                        <div class="text-[10px] text-slate-400 mt-0.5">
                                            Min: <span
                                                x-text="new Intl.NumberFormat('id-ID').format(item.harga_minimal)"></span>
                                            | Max: <span
                                                x-text="new Intl.NumberFormat('id-ID').format(item.harga_maksimal)"></span>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-slate-500 mt-3 text-right">Menampilkan maksimal 50 data teratas.</p>
            </div>
            <div class="flex items-center justify-between mt-4 border-t border-slate-100 pt-4">
                <p class="text-xs text-slate-500">
                    Menampilkan total <span class="font-bold text-slate-700"
                        x-text="new Intl.NumberFormat('id-ID').format(pagination.total || 0)"></span> data.
                </p>

                <!-- Tombol Navigasi Paginasi -->
                <div x-show="pagination.last_page > 1" class="flex items-center gap-2">

                    <!-- Tombol Sebelumnya -->
                    <button @click="gantiHalaman(pagination.current_page - 1)" :disabled="pagination.current_page === 1"
                        class="px-3 py-1.5 text-xs font-bold rounded-lg transition-colors"
                        :class="pagination.current_page === 1 ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-50'">
                        &laquo; Prev
                    </button>

                    <!-- Info Nomor Halaman -->
                    <span class="px-3 py-1 text-xs font-bold text-slate-600">
                        Hal <span x-text="pagination.current_page"></span> dari <span
                            x-text="pagination.last_page"></span>
                    </span>

                    <!-- Tombol Selanjutnya -->
                    <button @click="gantiHalaman(pagination.current_page + 1)"
                        :disabled="pagination.current_page === pagination.last_page"
                        class="px-3 py-1.5 text-xs font-bold rounded-lg transition-colors"
                        :class="pagination.current_page === pagination.last_page ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : 'bg-indigo-50 border border-indigo-200 text-indigo-700 hover:bg-indigo-100'">
                        Next &raquo;
                    </button>

                </div>
            </div>
            <!-- State Awal / Kosong -->
            <div x-show="!isLoading && hasil.length === 0"
                class="text-center py-16 bg-slate-50 rounded-xl border border-slate-200 border-dashed">
                <svg class="w-12 h-12 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
                <p class="text-slate-500 font-medium text-sm"
                    x-text="(nama_barang !== '' || kode_rekening !== '' || selectedKodeBelanja.length > 0 || kategori !== '' || tahun !== '') ? 'Data tidak ditemukan dengan kriteria tersebut.' : 'Isi salah satu kolom pencarian di atas untuk mulai mencari.'">
                </p>
            </div>
        </div>

    </div>

    <style>
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 10px;
        }
    </style>

    <!-- Script Native Nama File -->
    <script>
        const importInput = document.getElementById('file_import');
        if (importInput) importInput.addEventListener('change', function(e) {
            var fileName = e.target.files[0] ? e.target.files[0].name : '';
            var textElement = document.getElementById('file-text');
            if(fileName) {
                textElement.textContent = fileName;
                textElement.classList.add('text-indigo-600', 'font-bold');
            } else {
                textElement.textContent = 'Pilih atau letakkan file di sini...';
                textElement.classList.remove('text-indigo-600', 'font-bold');
            }
        });

        const importStatusLabels = {
            queued: 'Menunggu antrean',
            processing: 'Sedang diproses',
            completed: 'Selesai',
            failed: 'Gagal'
        };

        document.querySelectorAll('[data-import-batch]').forEach((batch) => {
            const pollStatus = async () => {
                try {
                    const response = await fetch(batch.dataset.statusUrl, {
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-store'
                    });
                    if (!response.ok) throw new Error(`Gagal membaca status import (${response.status}).`);

                    const status = await response.json();
                    batch.dataset.status = status.status;
                    batch.querySelector('[data-import-status-label]').textContent =
                        importStatusLabels[status.status] || status.status;

                    const error = batch.querySelector('[data-import-error]');
                    error.textContent = status.error || '';
                    error.hidden = !status.error;

                    if (status.status === 'queued' || status.status === 'processing') {
                        setTimeout(pollStatus, 5000);
                    }
                } catch (error) {
                    console.error('Gagal memperbarui status import barang:', error);
                    setTimeout(pollStatus, 10000);
                }
            };

            if (batch.dataset.status === 'queued' || batch.dataset.status === 'processing') {
                setTimeout(pollStatus, 3000);
            }
        });
    </script>

    <!-- Script AlpineJS Utama -->
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('pencarianBarang', () => ({
                nama_barang: '',
                kode_rekening: '',
                kategori: '',
                tahun: '',
                selectedKodeBelanja: [],

                rekeningOptions: @json($rekeningList),
                rekeningSearch: '',
                rekeningOpen: false,

                hasil: [],
                isLoading: false,
                pagination: {},
                get filteredRekening() {
                    if (this.rekeningSearch === '') return this.rekeningOptions;
                    const searchLower = this.rekeningSearch.toLowerCase();
                    return this.rekeningOptions.filter(rek =>
                        rek.kode_rekening.toLowerCase().includes(searchLower) ||
                        rek.nama_rekening.toLowerCase().includes(searchLower)
                    );
                },

                pilihRekening(rek) {
                    this.kode_rekening = rek.kode_rekening;
                    this.rekeningSearch = rek.kode_rekening;
                    this.rekeningOpen = false;
                    this.cariData();
                },
                gantiHalaman(page) {
                    // Validasi agar tidak bisa ke halaman minus atau melebihi batas halaman
                    if (page >= 1 && page <= this.pagination.last_page) {
                        this.cariData(page);
                    }
                },

                async cariData(page = 1) {
                    if (this.nama_barang.trim() === '' &&
                        this.kode_rekening.trim() === '' &&
                        this.selectedKodeBelanja.length === 0 &&
                        this.kategori === '' &&
                        this.tahun === '') {
                        this.hasil = [];
                        this.pagination = {};
                        return;
                    }

                    this.isLoading = true;

                    try {
                        const params = new URLSearchParams({
                            nama_barang: this.nama_barang,
                            kode_rekening: this.kode_rekening,
                            kategori: this.kategori,
                            tahun: this.tahun,
                            page: page
                        });

                        if (this.selectedKodeBelanja.length > 0) {
                            params.append('kode_belanja', this.selectedKodeBelanja.join(','));
                        }

                        const response = await fetch(`{{ route('api.barang.search') }}?${params.toString()}`);
                        const data = await response.json();
                        this.hasil = data.data;
                        this.pagination = {
                            current_page: data.current_page,
                            last_page: data.last_page,
                            total: data.total
                        };
                    } catch (error) {
                        console.error("Terjadi kesalahan saat mencari data:", error);
                    } finally {
                        this.isLoading = false;
                    }
                }
            }))
        })
    </script>
</x-app-layout>
