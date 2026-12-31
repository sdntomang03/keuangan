<x-app-layout>
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.tailwindcss.min.css" rel="stylesheet">

    <style>
        #tabel-barang tbody td {
            padding: .75rem 1rem;
            vertical-align: top;
            color: #475569;
        }

        #tabel-barang tbody td:nth-child(-n+3) {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: .75rem;
        }

        #tabel-barang tbody tr:hover {
            background: #f8fafc;
        }

        #tabel-barang_wrapper select {
            padding-right: 2rem;
            border-radius: .5rem;
        }

        #tabel-barang_wrapper input[type="search"] {
            border-radius: .5rem;
        }
    </style>

    <div class="max-w-screen-2xl mx-auto py-8 px-4 sm:px-6 lg:px-8 min-h-screen space-y-6">

        {{-- Header --}}
        <header class="border-b border-slate-200 pb-5">
            <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">Manajemen Komponen Barang</h2>
            <p class="mt-1.5 text-sm text-slate-500">
                Data barang dikelompokkan berdasarkan tahun. Gunakan filter tahun untuk mencari komponen.
            </p>
        </header>

        {{-- FORM IMPORT (JSON / EXCEL) --}}
        @role('admin')
        <div class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Import data barang</h3>
                    <p class="mt-0.5 text-sm text-slate-500">Import diproses di latar belakang. Pantau statusnya pada
                        daftar di bawah.</p>
                </div>
                <a href="{{ route('barang.template') }}"
                    class="inline-flex items-center px-4 py-2 bg-white text-slate-700 border border-slate-300 shadow-sm hover:bg-slate-50 rounded-lg text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600">
                    <svg class="w-4 h-4 mr-2 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    Unduh Template Import
                </a>
            </div>
            <form action="{{ route('barang.import') }}" method="POST" enctype="multipart/form-data"
                class="flex flex-col md:flex-row items-end gap-4">
                @csrf
                <div class="w-full md:w-36">
                    <label for="tahun_import" class="block text-sm font-medium text-slate-700 mb-1.5">Tahun
                        Barang</label>
                    <input id="tahun_import" type="number" name="tahun" min="1900" max="2100" value="{{ date('Y') }}"
                        required
                        class="w-full h-11 px-3.5 text-sm text-slate-800 bg-white border border-slate-300 rounded-lg shadow-sm placeholder:text-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 transition">
                </div>
                <div class="flex-1 w-full">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Pilih File (JSON / XLSX /
                        CSV)</label>
                    <label for="file_import"
                        class="flex items-center justify-center w-full h-11 px-4 border border-dashed border-slate-300 rounded-lg cursor-pointer bg-slate-50 hover:bg-indigo-50 hover:border-indigo-400 focus-within:ring-2 focus-within:ring-indigo-600 transition relative">
                        <svg class="w-5 h-5 text-indigo-500 mr-2 shrink-0" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                        </svg>
                        <span id="file-text" class="text-sm font-medium text-slate-600 truncate">Klik untuk memilih
                            file...</span>
                        <input id="file_import" type="file" name="file_import" accept=".json,.xlsx,.xls,.csv" required
                            class="sr-only" />
                    </label>
                </div>
                <button type="submit"
                    class="w-full md:w-auto h-11 px-6 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 transition flex items-center justify-center shrink-0">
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
        <section class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 p-6">
            <h3 class="text-base font-semibold text-slate-900 mb-3">Status import barang</h3>
            <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
                @foreach($importBatches as $batch)
                <article data-import-batch data-status="{{ $batch->status }}"
                    data-status-url="{{ route('barang.import.status', $batch) }}"
                    class="group py-3 first:pt-0 last:pb-0">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-sm font-semibold text-slate-700">
                            {{ $batch->file_name }} · Tahun {{ $batch->tahun }}
                        </span>
                        <span data-import-status-label
                            class="rounded-full px-2.5 py-1 text-xs font-semibold bg-slate-100 text-slate-700 group-data-[status=processing]:bg-indigo-50 group-data-[status=processing]:text-indigo-700 group-data-[status=completed]:bg-emerald-50 group-data-[status=completed]:text-emerald-700 group-data-[status=failed]:bg-rose-50 group-data-[status=failed]:text-rose-700">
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

        {{-- AREA PENCARIAN & TABEL --}}
        <div x-data="pencarianBarang" class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 p-6">
            <h3 class="mb-5 text-base font-semibold text-slate-900">Filter &amp; pencarian data</h3>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">

                <!-- 1. Filter Nama Barang -->
                <div>
                    <label for="filter-nama-barang" class="block text-sm font-medium text-slate-700 mb-1.5">Nama
                        Barang</label>
                    <input id="filter-nama-barang" type="text" x-model="nama_barang" @input.debounce.500ms="cariData()"
                        placeholder="Ketik nama barang..."
                        class="w-full h-11 px-3.5 text-sm text-slate-800 bg-white border border-slate-300 rounded-lg shadow-sm placeholder:text-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 transition">
                </div>

                <!-- 2. Filter Kode Rekening (Searchable Select Custom) -->
                <div class="relative" @click.away="rekeningOpen = false">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Kode Rekening</label>
                    <div class="relative">
                        <input type="text" x-model="rekeningSearch" @focus="rekeningOpen = true"
                            @input="rekeningOpen = true; kode_rekening = ''"
                            placeholder="Ketik untuk mencari rekening..."
                            class="w-full h-11 px-3.5 text-sm text-slate-800 bg-white border border-slate-300 rounded-lg shadow-sm placeholder:text-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 transition pr-10 font-mono">
                        <input id="filter-kode-rekening" type="hidden" x-model="kode_rekening">

                        <!-- Tombol Clear -->
                        <button x-show="rekeningSearch !== ''"
                            @click="rekeningSearch = ''; kode_rekening = ''; $nextTick(() => cariData());" type="button"
                            aria-label="Hapus pilihan rekening"
                            class="absolute right-3 top-3.5 text-slate-400 hover:text-rose-500 transition"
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
                    <label for="filter-kategori"
                        class="block text-sm font-medium text-slate-700 mb-1.5">Kategori</label>
                    <select id="filter-kategori" x-model="kategori" @change="cariData()"
                        class="w-full h-11 px-3.5 text-sm text-slate-800 bg-white border border-slate-300 rounded-lg shadow-sm placeholder:text-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 transition">
                        <option value="">-- Semua Kategori --</option>
                        @foreach($kategoriList as $kat)
                        <option value="{{ $kat }}">{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-tahun" class="block text-sm font-medium text-slate-700 mb-1.5">Tahun</label>
                    <select id="filter-tahun" x-model="tahun" @change="cariData()"
                        class="w-full h-11 px-3.5 text-sm text-slate-800 bg-white border border-slate-300 rounded-lg shadow-sm placeholder:text-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 transition">
                        <option value="">-- Semua Tahun --</option>
                        @foreach($tahunList as $tahun)
                        <option value="{{ $tahun }}">{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- 4. Filter Kode Belanja (Checklist) -->
                <div class="md:col-span-4 border-t border-slate-100 pt-4">
                    <p class="mb-2 text-sm font-medium text-slate-700">Pilih Kode Belanja / Barang</p>
                    <div class="flex flex-wrap gap-2 max-h-32 overflow-y-auto p-1">
                        @foreach($kodeBelanjaList as $kb)
                        <label
                            class="inline-flex items-center cursor-pointer border rounded-lg px-3 py-1.5 hover:border-indigo-300 transition"
                            :class="selectedKodeBelanja.includes($el.querySelector('input').value) ? 'bg-indigo-50 border-indigo-500' : 'bg-white border-slate-200'">
                            <input type="checkbox"
                                class="filter-kode-belanja w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-600 cursor-pointer"
                                value="{{ $kb }}" x-model="selectedKodeBelanja" @change="cariData()">
                            <span class="ml-2 text-xs font-semibold text-slate-700 font-mono">{{ $kb }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table id="tabel-barang" class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3 text-xs font-semibold whitespace-nowrap">Kode Rekening</th>
                            <th class="px-4 py-3 text-xs font-semibold whitespace-nowrap">Kode Belanja</th>
                            <th class="px-4 py-3 text-xs font-semibold whitespace-nowrap">ID Barang</th>
                            <th class="px-4 py-3 text-xs font-semibold whitespace-nowrap">Tahun</th>
                            <th class="px-4 py-3 text-xs font-semibold whitespace-nowrap">Kategori</th>
                            <th class="px-4 py-3 text-xs font-semibold whitespace-nowrap">Nama Barang & Satuan</th>
                            <th class="px-4 py-3 text-xs font-semibold whitespace-nowrap text-right">Harga</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white"></tbody>
                </table>
            </div>
        </div>


        @role('admin')
        @if($tahunList->isNotEmpty())
        <details class="group bg-white rounded-2xl ring-1 ring-rose-200">
            <summary
                class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-2xl px-6 py-4 text-sm font-semibold text-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                <span>Zona berbahaya: hapus data per tahun</span>
                <svg class="w-4 h-4 transition group-open:rotate-180" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </summary>
            <div class="border-t border-rose-100 px-6 py-5">
                <p class="mb-4 text-sm text-slate-500">Data yang dihapus tidak dapat dipulihkan.</p>
                <form action="{{ route('barang.destroy-year', ['tahun' => $tahunList->first()]) }}" method="POST"
                    class="flex flex-col sm:flex-row sm:items-end gap-3"
                    onsubmit="return confirm('Hapus seluruh barang pada tahun yang dipilih? Data yang dihapus tidak dapat dipulihkan.');">
                    @csrf
                    @method('DELETE')
                    <div class="flex-1">
                        <label for="tahun_hapus" class="block text-sm font-medium text-slate-700 mb-1.5">Hapus Semua
                            Barang berdasarkan Tahun</label>
                        <select id="tahun_hapus" required
                            onchange="this.form.action = '{{ url('/barang/tahun') }}/' + this.value"
                            class="w-full sm:w-48 h-11 px-3.5 text-sm text-slate-800 bg-white border border-slate-300 rounded-lg shadow-sm placeholder:text-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 transition">
                            @foreach($tahunList as $tahun)
                            <option value="{{ $tahun }}">{{ $tahun }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit"
                        class="h-11 px-4 bg-rose-600 text-white rounded-lg text-sm font-semibold hover:bg-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2">
                        Hapus Barang Tahun Terpilih
                    </button>
                </form>
            </div>
        </details>
        @endif
        @endrole

    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.tailwindcss.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (!window.jQuery || !jQuery.fn.DataTable) {
                return;
            }

            window.barangTable = jQuery('#tabel-barang').DataTable({
                processing: true,
                serverSide: true,
                deferLoading: 0,
                ajax: {
                    url: '{{ route('api.barang.search') }}',
                    data: function (data) {
                        data.nama_barang = document.getElementById('filter-nama-barang').value;
                        data.kode_rekening = document.getElementById('filter-kode-rekening').value;
                        data.kategori = document.getElementById('filter-kategori').value;
                        data.tahun = document.getElementById('filter-tahun').value;
                        data.kode_belanja = Array.from(document.querySelectorAll('.filter-kode-belanja:checked'))
                            .map(input => input.value)
                            .join(',');
                    }
                },
                columns: [
                    { data: 'kode_rekening', name: 'kode_rekening', render: jQuery.fn.dataTable.render.text() },
                    { data: 'kode_belanja', name: 'kode_belanja', render: jQuery.fn.dataTable.render.text() },
                    { data: 'id_barang', name: 'id_barang', render: jQuery.fn.dataTable.render.text() },
                    { data: 'tahun', name: 'tahun' },
                    {
                        data: 'kategori',
                        name: 'kategori',
                        render: function (value, type) {
                            if (type !== 'display') return value;
                            const span = document.createElement('span');
                            span.className = 'inline-block rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700';
                            span.textContent = value || '-';
                            return span.outerHTML;
                        }
                    },
                    {
                        data: 'nama_barang',
                        name: 'nama_barang',
                        render: function (value, type, row) {
                            if (type !== 'display') return value;
                            const container = document.createElement('div');
                            const name = document.createElement('div');
                            name.className = 'font-semibold whitespace-normal text-slate-900';
                            name.textContent = value || '-';
                            container.appendChild(name);

                            const meta = document.createElement('div');
                            meta.className = 'mt-1 flex items-center gap-2 text-[11px] text-slate-500';
                            meta.textContent = `Satuan: ${row.satuan || '-'}`;
                            if (row.digunakan_rkas) {
                                const badge = document.createElement('span');
                                badge.className = 'rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700';
                                badge.textContent = 'RKAS';
                                meta.appendChild(badge);
                            }
                            container.appendChild(meta);
                            return container.outerHTML;
                        }
                    },
                    {
                        data: 'harga_barang',
                        name: 'harga_barang',
                        className: 'text-right',
                        render: function (value, type, row) {
                            if (type !== 'display') return value;
                            const container = document.createElement('div');
                            const price = document.createElement('div');
                            price.className = 'font-semibold tabular-nums whitespace-nowrap text-slate-900';
                            price.textContent = `Rp ${new Intl.NumberFormat('id-ID').format(value || 0)}`;
                            container.appendChild(price);

                            const range = document.createElement('div');
                            range.className = 'mt-0.5 text-[11px] text-slate-500 whitespace-nowrap';
                            range.textContent = `Min: ${new Intl.NumberFormat('id-ID').format(row.harga_minimal || 0)} | Max: ${new Intl.NumberFormat('id-ID').format(row.harga_maksimal || 0)}`;
                            container.appendChild(range);
                            return container.outerHTML;
                        }
                    }
                ],
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json',
                    emptyTable: 'Isi filter atau pencarian untuk menampilkan data barang.',
                    zeroRecords: 'Barang tidak ditemukan.'
                },
                pageLength: 25,
                lengthMenu: [10, 25, 50, 100],
                order: [[3, 'desc'], [6, 'asc']],
                autoWidth: false,
                dom: '<"mb-4 flex flex-col items-center justify-between gap-3 sm:flex-row"lf>rt<"mt-4 flex flex-col items-center justify-between gap-3 sm:flex-row"ip>'
            });
        });
    </script>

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
                textElement.textContent = 'Klik untuk memilih file...';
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
                    this.$nextTick(() => this.cariData());
                },
                cariData() {
                    if (window.barangTable) {
                        window.barangTable.draw();
                    }
                }
            }))
        })
    </script>
</x-app-layout>