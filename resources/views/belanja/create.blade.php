<x-app-layout>
    @if ($errors->any())
    <div x-data="{ show: true }" x-show="show" x-transition.duration.300ms
        class="bg-red-50 dark:bg-red-950/40 border-l-4 border-red-500 dark:border-red-400 p-4 mb-6 rounded-r-xl shadow-sm relative">

        <div class="flex justify-between items-start">
            {{-- KIRI: Icon & Pesan Error --}}
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                            clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-bold text-red-800 dark:text-red-200 uppercase tracking-wide">
                        Terdapat Kesalahan Input
                    </h3>
                    <div class="mt-2 text-sm text-red-700 dark:text-red-300">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            {{-- KANAN: Tombol Close --}}
            <div class="ml-4 flex-shrink-0 flex">
                <button @click="show = false" type="button"
                    class="bg-red-50 dark:bg-red-900/40 rounded-md inline-flex text-red-500 dark:text-red-300 hover:text-red-800 dark:hover:text-white hover:bg-red-100 dark:hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-offset-2 dark:focus:ring-offset-gray-900 focus:ring-red-500 transition-colors">
                    <span class="sr-only">Close</span>
                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                        aria-hidden="true">
                        <path fill-rule="evenodd"
                            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                            clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
        </div>
    </div>
    @endif
    <div class="py-12 bg-gray-50 dark:bg-gray-950 min-h-screen" x-data="belanjaForm()" x-init="init()">
        <div class="max-w-screen-2xl mx-auto sm:px-6 lg:px-8">

            <div
                class="mb-6 p-5 rounded-2xl shadow-lg text-white flex justify-between items-center
    {{ $anggaran->singkatan == 'BOS' ? 'bg-gradient-to-r from-indigo-600 to-blue-500' : 'bg-gradient-to-r from-emerald-600 to-teal-500' }}">

                <div class="flex items-center gap-4">
                    <div
                        class="p-3 bg-white/20 rounded-xl text-center min-w-[60px] backdrop-blur-sm border border-white/30">
                        <p class="text-[10px] font-bold uppercase leading-none">TW</p>
                        <p class="text-2xl font-black leading-none mt-1">{{ $sekolah->triwulan_aktif }}</p>
                    </div>

                    <div>
                        <p class="text-[10px] uppercase font-bold opacity-80 tracking-widest">Input BKU Belanja</p>
                        <h2 class="text-2xl font-black uppercase tracking-tight">
                            {{ $anggaran->singkatan }} — TAHUN {{ $anggaran->tahun }}
                        </h2>
                    </div>
                </div>

                <div class="text-right border-l border-white/20 pl-6 hidden md:block">
                    <p class="text-sm font-bold">{{ $sekolah->nama_sekolah }}</p>
                    <p class="text-[10px] opacity-75 italic tracking-wide uppercase">NPSN: {{ $sekolah->npsn }}</p>
                    <p class="text-xs opacity-90 mt-1">Bendahara: {{ $sekolah->nama_bendahara }}</p>
                </div>
            </div>

            <form action="{{ route('belanja.store') }}" method="POST" class="space-y-6">
                @csrf

                <div
                    class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 grid grid-cols-1 md:grid-cols-3 gap-6">

                    <div class="space-y-4">
                        <label class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Detail Nota</label>
                        <input type="date" name="tanggal" class="w-full rounded-xl border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-blue-500"
                            value="{{ old('tanggal') }}" required>
                        <input type="text" name="no_bukti" placeholder="Nomor Bukti"
                            class="w-full rounded-xl border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500" value="{{ old('no_bukti') }}" required>
                    </div>

                    <div x-data="rekananDropdown({
                            initialId: '{{ old('rekanan_id') }}',
                            initialName: '{{ $rekanans->where('id', old('rekanan_id'))->first()->nama_rekanan ?? '' }}'
                        })" class="relative">

                        <label class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Penerima / Toko</label>

                        <div @click="open = !open"
                            class="cursor-pointer border border-gray-200 dark:border-gray-600 rounded-xl p-2 mt-4 bg-white dark:bg-gray-900 text-sm text-gray-800 dark:text-gray-100 flex justify-between items-center">
                            <span x-text="selectedName ? selectedName : 'Pilih Rekanan...'"></span>
                            <input type="hidden" name="rekanan_id" :value="selectedId">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>

                        <div x-show="open" @click.away="open = false" x-cloak
                            class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg max-h-60 overflow-y-auto p-2">

                            <input type="text" x-model="search" @input.debounce.500ms="fetchData()"
                                placeholder="Cari..."
                                class="w-full mb-2 border-gray-200 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 focus:ring-indigo-500">

                            <div x-show="isLoading" class="p-2 text-xs text-blue-500 dark:text-blue-300 text-center font-bold">
                                Mencari data...
                            </div>

                            <template x-for="r in rekanans" :key="r.id">
                                <div @click="selectRekanan(r)"
                                    class="p-2 text-gray-700 dark:text-gray-200 hover:bg-indigo-50 dark:hover:bg-gray-700 cursor-pointer rounded-lg text-sm">
                                    <span x-text="r.nama_rekanan"></span>
                                </div>
                            </template>

                            <div x-show="rekanans.length === 0 && !isLoading"
                                class="p-2 text-xs text-gray-400 dark:text-gray-500 text-center">
                                Tidak ditemukan
                            </div>
                        </div>

                        <div class="mt-4">
                            <input type="text" name="rincian" value="{{ old('rincian') }}"
                                placeholder="Input Rincian (Opsional)"
                                class="w-full rounded-xl border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 mt-2 text-sm focus:ring-blue-500 placeholder-gray-400 dark:placeholder-gray-500">
                        </div>

                    </div>

                    <div class="space-y-4 border-l border-gray-100 dark:border-gray-700 md:pl-4">
                        <label class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Uraian Transaksi</label>
                        <textarea name="uraian" rows="5"
                            class="w-full rounded-xl border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 text-sm focus:ring-blue-500"
                            required>{{ old('uraian') }}</textarea>
                    </div>

                </div>

                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                    <div class="p-6 bg-gray-50/80 dark:bg-gray-900/70 border-b border-gray-200 dark:border-gray-700 grid grid-cols-1 md:grid-cols-3 gap-6">

                        {{-- 1. KEGIATAN --}}
                        <div>
                            <label class="text-[11px] font-bold text-gray-600 dark:text-gray-300 uppercase block mb-2 tracking-widest">1.
                                Pilih Kegiatan</label>
                            <select x-model="selectedIdbl" @change="fetchRekening()"
                                class="w-full rounded-xl border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 text-sm">
                                <option value="">-- Cari Kegiatan --</option>
                                @foreach ($listKegiatan as $k)
                                <option value="{{ $k->idbl }}">{{ $k->namagiat }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- 2. REKENING --}}
                        <div>
                            <label class="text-[11px] font-bold text-gray-600 dark:text-gray-300 uppercase block mb-2 tracking-widest">2.
                                Pilih Kode Akun</label>
                            <select x-model="selectedRekening" @change="fetchKeterangan()" :disabled="!rekenings.length"
                                class="w-full rounded-xl border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 text-sm">
                                <option value="">-- Pilih Rekening --</option>
                                <template x-for="rek in rekenings" :key="rek.koderekening">
                                    <option :value="rek.koderekening"
                                        x-text="rek.koderekening + ' - ' + rek.namarekening"></option>
                                </template>
                            </select>
                        </div>

                        {{-- 3. KETERANGAN (BARU) --}}
                        <div>
                            <label class="text-[11px] font-bold text-gray-600 dark:text-gray-300 uppercase block mb-2 tracking-widest">3.
                                Pilih Keterangan</label>
                            <select x-model="selectedKeterangan" @change="fetchKomponen()"
                                :disabled="!keterangans.length" class="w-full rounded-xl border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 text-sm">
                                <option value="">-- Pilih Detail --</option>
                                <option value="ALL" class="font-bold text-blue-600 dark:text-blue-300">-- TAMPILKAN SEMUA --</option>
                                <template x-for="ket in keterangans" :key="ket.keterangan">
                                    <option :value="ket.keterangan" x-text="ket.keterangan"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-800 text-white uppercase text-[10px] tracking-widest">
                                <tr>
                                    <th class="px-6 py-4 text-left">Komponen RKAS</th>
                                    <th class="px-6 py-4 text-center w-32">Volume</th>

                                    <th class="px-6 py-4 text-right w-44">
                                        <div class="flex items-center justify-end gap-2">
                                            <span>Harga Satuan</span>
                                            <button type="button" @click="roundAllPrices()"
                                                x-show="items.length > 0" title="Bulatkan semua harga"
                                                class="bg-green-500 hover:bg-green-400 text-white p-1 rounded transition-all shadow-sm active:scale-90 duration-300">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M2.25 6L9 12.75l4.286-4.286a11.948 11.948 0 014.306 6.43l.776 2.898m0 0l3.182-5.511m-3.182 5.511l-5.511-3.182" />
                                                </svg>
                                            </button>
                                            <button type="button" @click="syncAllWithHistory()"
                                                x-show="items.length > 0" title="Sync Semua Nama Komponen"
                                                class="bg-indigo-500 hover:bg-indigo-400 text-white p-1 rounded transition-all shadow-sm active:rotate-180 duration-300">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="3"
                                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                            </button>


                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-right w-40">Subtotal</th>
                                    <th class="px-6 py-4 text-center w-16"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700 bg-white dark:bg-gray-800">
                                <template x-for="(item, index) in items" :key="index">
                                    <tr
                                        class="hover:bg-emerald-50 dark:hover:bg-emerald-950/30 hover:ring-1 hover:ring-inset hover:ring-emerald-200 dark:hover:ring-emerald-800 transition-all duration-200 group">
                                        <td class="px-6 py-4">
                                            {{-- 1. Nama Komponen (Tetap di baris atas sendiri agar dominan) --}}
                                            <input type="text" :name="'items[' + index + '][namakomponen]'"
                                                x-model="item.namakomponen"
                                                class="w-full border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-800 dark:text-gray-100 rounded-lg text-sm font-bold p-1.5 mb-2 shadow-sm focus:ring-blue-500">

                                            {{-- 2. Baris Gabungan: Spek dan Keterangan --}}
                                            <div class="flex items-center gap-3 px-1">

                                                {{-- Input Spek (Kita beri w-1/2 agar berbagi ruang secara adil) --}}
                                                <div class="w-2/3 flex items-center gap-1.5">
                                                    <span
                                                        class="text-[9px] font-black text-gray-400 dark:text-gray-500 uppercase italic">Spek:</span>
                                                    <input type="text" :name="'items[' + index + '][spek]'"
                                                        x-model="item.spek"
                                                        class="w-full border-gray-200 dark:border-gray-700 rounded-md text-[11px] italic text-blue-600 dark:text-blue-300 p-1 bg-blue-50/30 dark:bg-blue-950/30 focus:bg-white dark:focus:bg-gray-800 transition">
                                                </div>

                                                {{-- Menampilkan Keterangan RKAS (W-1/2 dengan border kiri sebagai
                                                pemisah) --}}
                                                <div class="w-1/3 pl-3 border-l border-gray-200 dark:border-gray-600">
                                                    <span
                                                        class="text-[9px] font-black text-gray-400 dark:text-gray-500 uppercase block tracking-tighter">Keterangan</span>
                                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-tight truncate"
                                                        :title="item.keterangan" x-text="item.keterangan || '-'"></p>
                                                </div>
                                            </div>

                                            {{-- Hidden ID --}}
                                            <input type="hidden" :name="'items[' + index + '][idblrinci]'"
                                                x-model="item.idblrinci">
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <input type="number" step="1" :name="'items[' + index + '][volume]'"
                                                x-model="item.volume" @input="validateVolume(item); calculateTotal()"
                                                class="w-20 border-gray-200 dark:border-gray-600 rounded-lg text-center font-bold text-blue-700 dark:text-blue-300 bg-white dark:bg-gray-900 p-1">

                                            <div class="mt-1 flex flex-col items-center">
                                                <span
                                                    class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-tighter"
                                                    x-text="item.satuan"></span>

                                                <p class="text-[8px] text-gray-400 dark:text-gray-500 uppercase tracking-tighter">
                                                    Maks: <span x-text="item.max_volume" class="font-bold"></span>
                                                </p>
                                            </div>

                                            <input type="hidden" :name="'items[' + index + '][satuan]'"
                                                :value="item.satuan">
                                        </td>

                                        <td class="px-5 py-4">
                                            <div class="relative flex items-center">
                                                <span class="absolute left-2 text-gray-400 text-xs">Rp</span>

                                                <div class="relative">
                                                    <div
                                                        class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                        <span class="text-gray-500 text-xs">Rp</span>
                                                    </div>
                                                    <input type="number" step="any"
                                                        :name="'items[' + index + '][harga_satuan]'"
                                                        x-model="item.harga_satuan" @input="calculateTotal()"
                                                        class="w-full pl-8 pr-3 py-1.5 border-gray-200 dark:border-gray-600 rounded-lg text-right text-sm font-bold bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-blue-500 shadow-sm">
                                                </div>

                                                <button type="button" @click="roundItem(index)"
                                                    title="Bulatkan sesuai aturan sekolah"
                                                    class="absolute right-1 top-1/2 -translate-y-1/2 p-1 text-gray-400 dark:text-gray-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-950/50 rounded transition-all duration-300 active:rotate-180">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5"
                                                        fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2.5"
                                                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                    </svg>
                                                </button>
                                            </div>

                                            <div class="mt-1 px-1 flex justify-between items-center">
                                                <span class="text-[9px] text-gray-400 dark:text-gray-500 uppercase font-bold">Pagu
                                                    ARKAS:</span>
                                                <span class="text-[10px] text-gray-500 dark:text-gray-400 italic font-medium"
                                                    x-text="formatRupiah(item.harga_asli)">
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-right font-bold text-gray-900 dark:text-gray-100"
                                            x-text="formatRupiah(item.volume * item.harga_satuan)"></td>
                                        <td class="px-6 py-4 text-center">
                                            <button type="button" @click="removeItem(index)"
                                                class="text-red-300 dark:text-red-400 hover:text-red-600 dark:hover:text-red-300">&times;</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 self-start">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Pengaturan Pajak</h3>
                            <button type="button" @click="addPajak()"
                                class="text-[10px] bg-orange-100 dark:bg-orange-950/50 text-orange-600 dark:text-orange-300 px-4 py-1.5 rounded-full font-bold hover:bg-orange-200 dark:hover:bg-orange-900">+
                                TAMBAH PAJAK</button>
                        </div>

                        <template x-for="(pajak, pIndex) in pajaks" :key="pIndex">
                            <div class="flex gap-3 mb-4 items-center bg-gray-50 dark:bg-gray-900 p-3 rounded-xl border border-gray-100 dark:border-gray-700">
                                <input type="hidden" :name="'pajaks[' + pIndex + '][id_master]'"
                                    :value="pajak.id_master">
                                <input type="hidden" :name="'pajaks[' + pIndex + '][nominal]'" :value="pajak.nominal">

                                <select x-model="pajak.id_master" @change="calculateTotal()"
                                    class="flex-1 rounded-xl border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 text-sm">
                                    <option value="">-- Pilih Jenis Pajak --</option>
                                    <template x-for="master in masterPajaks" :key="master.id">
                                        <option :value="master.id"
                                            x-text="master.nama_pajak + ' (' + master.persen + '%)'"></option>
                                    </template>
                                </select>

                                <div class="w-32 text-sm font-bold text-orange-700 dark:text-orange-300 text-right"
                                    x-text="formatRupiah(pajak.nominal)"></div>

                                <button type="button" @click="removePajak(pIndex)"
                                    class="text-red-400 dark:text-red-300 hover:text-red-300 font-bold px-2">&times;</button>
                            </div>
                        </template>
                        <p class="text-[10px] text-gray-400 dark:text-gray-500 italic mt-4">* Pajak berjenis 'Penambah' (seperti PPN) akan
                            menaikkan nilai Bruto BKU.</p>
                    </div>

                    <div class="bg-gray-900 p-8 rounded-3xl shadow-2xl text-white">
                        <div class="space-y-4">
                            <div class="flex justify-between items-center text-gray-400 border-b border-gray-800 pb-2">
                                <span class="text-[10px] uppercase font-bold tracking-widest">Sub Total</span>
                                <span class="text-lg font-medium" x-text="formatRupiah(totalHargaBersih)"></span>
                            </div>

                            <div class="flex justify-between items-center text-blue-400">
                                <span class="text-[10px] uppercase font-bold tracking-widest">+ PPN</span>
                                <span class="text-lg" x-text="formatRupiah(totalPenambah)"></span>
                            </div>

                            <div
                                class="flex justify-between items-center bg-blue-600/20 p-4 rounded-2xl border border-blue-500/50 shadow-inner my-4">
                                <div>
                                    <span
                                        class="text-[10px] uppercase font-black tracking-[0.2em] block text-blue-300">Total</span>
                                    <span class="text-[9px] text-blue-200 opacity-70">Nilai realisasi</span>
                                </div>
                                <span class="text-3xl font-black text-blue-400"
                                    x-text="formatRupiah(totalBruto)"></span>
                            </div>

                            <div
                                class="flex justify-between items-center text-orange-400 border-b border-gray-800 pb-4">
                                <div class="flex flex-col">
                                    <span class="text-xs uppercase font-bold tracking-widest">Total PPH</span>
                                    <span class="text-[10px] text-gray-500 dark:text-gray-400 italic">Potongan Pajak Pengurang</span>
                                </div>
                                <span class="text-xl font-bold" x-text="'- ' + formatRupiah(totalPajak)"></span>
                            </div>

                            <div class="pt-4 flex justify-between items-end">
                                <div>
                                    <p class="text-[10px] text-emerald-400 uppercase font-bold tracking-[0.2em] mb-1">
                                        Diterima Rekanan (Netto Transfer)</p>
                                    <h3 class="text-4xl font-black text-emerald-400"
                                        x-text="formatRupiah(totalTransfer)"></h3>
                                </div>
                                <button type="submit"
                                    class="bg-blue-600 hover:bg-blue-500 text-white px-8 py-4 rounded-2xl font-black transition-all transform hover:scale-105 shadow-xl uppercase tracking-tighter">
                                    Simpan
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="sub_total" :value="totalHargaBersih">
                <input type="hidden" name="ppn" :value="totalPenambah">
                <input type="hidden" name="pph" :value="totalPajak">
                <input type="hidden" name="transfer" :value="totalTransfer">
                <input type="hidden" name="idbl" x-model="selectedIdbl" x-init="selectedIdbl = '{{ old('idbl') }}'">
                <input type="hidden" name="kodeakun" x-model="selectedRekening"
                    x-init="selectedRekening = '{{ old('kodeakun') }}'">
            </form>
        </div>
    </div>

    <script>
        function belanjaForm() {
        return {
            selectedIdbl: '{{ old('idbl') }}',
            selectedRekening: '{{ old('kodeakun') }}',
            rekenings: [],
            selectedKeterangan: '',
            keterangans: [],
            items: @json(old('items')) || [],
            pajaks: @json(old('pajaks')) || [],
            masterPajaks: @json($listPajak),
            roundingConfig: @json($roundingConfig),

            // Variabel hitung
            totalHargaBersih: 0, totalPenambah: 0, totalBruto: 0, totalPajak: 0, totalTransfer: 0,

            async init() {
                // Pulihkan list rekening jika ada IDBL lama
                if (this.selectedIdbl) {
                    const res = await fetch(`/api/get-rekening?idbl=${this.selectedIdbl}`);
                    this.rekenings = await res.json();

                    // Pastikan selectedRekening terpasang SETELAH list rekening ada
                    this.$nextTick(() => {
                        this.selectedRekening = '{{ old('kodeakun') }}';
                    });
                }
                this.calculateTotal();
            },

            async fetchRekening() {
                if (!this.selectedIdbl) return;

                // Reset Child Dropdowns
                this.selectedRekening = '';
                this.selectedKeterangan = '';
                this.rekenings = [];
                this.keterangans = [];
                this.items = [];

                const res = await fetch(`/api/get-rekening?idbl=${this.selectedIdbl}`);
                this.rekenings = await res.json();
            },

            // 2. Ambil Keterangan (Reset bawahnya) - FUNGSI BARU
            async fetchKeterangan() {
                if (!this.selectedRekening) return;

                // Reset Child Dropdowns
                this.selectedKeterangan = '';
                this.keterangans = [];
                this.items = [];

                const res = await fetch(`/api/get-keterangan?idbl=${this.selectedIdbl}&koderekening=${this.selectedRekening}`);
                this.keterangans = await res.json();
this.selectedKeterangan = 'ALL';

                // 2. Langsung panggil fetchKomponen agar tabel barang muncul otomatis
                this.fetchKomponen();
            },

            // 3. Ambil Komponen Akhir
            async fetchKomponen() {
                if (!this.selectedKeterangan) return;

                // Panggil API dengan parameter lengkap
                const res = await fetch(`/api/get-komponen?idbl=${this.selectedIdbl}&koderekening=${this.selectedRekening}&keterangan=${encodeURIComponent(this.selectedKeterangan)}`);

                const data = await res.json();

                // Mapping Data
                this.items = data.map(komp => ({
                    rkas_id: komp.id,
                    idblrinci: komp.idblrinci,
                    namakomponen: komp.namakomponen,
                    spek: komp.spek || '-',
                    volume: komp.volume_bulan,
                    satuan: komp.satuan,
                    max_volume: komp.volume_bulan,
                    harga_satuan: komp.hargasatuan,
                    harga_asli: komp.hargasatuan,
                    keterangan: komp.keterangan || '-'
                }));
                this.calculateTotal();
            },

            calculateTotal() {
                this.totalHargaBersih = this.items.reduce((sum, item) =>
                    sum + (parseFloat(item.volume || 0) * parseFloat(item.harga_satuan || 0)), 0);

                let penambah = 0;
                let potonganPPH = 0;

                this.pajaks.forEach(p => {
                    const master = this.masterPajaks.find(m => m.id == p.id_master);
                    if (master) {
                        p.nominal = Math.round(this.totalHargaBersih * (parseFloat(master.persen) / 100));
                        if (master.jenis === 'penambah') penambah += p.nominal;
                        else potonganPPH += p.nominal;
                    }
                });

                this.totalPenambah = penambah;
                this.totalBruto = this.totalHargaBersih + penambah;
                this.totalPajak = potonganPPH;
                this.totalTransfer = this.totalHargaBersih - potonganPPH;
            },

            formatRupiah(val) {
                return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
            },

            // Tambahkan fungsi helper ini di dalam methods Anda
calculateRounding(harga) {
    const nilai = Number(harga);
    if (!Number.isFinite(nilai) || nilai < 0) return harga;

    const rule = this.roundingConfig.rules.find(item =>
        nilai >= Number(item.min_price) &&
        (item.max_price === null || nilai <= Number(item.max_price))
    );
    const rounding = rule || this.roundingConfig.fallback;
    const increment = Number(rounding.increment);
    if (!Number.isFinite(increment) || increment <= 0) return nilai;

    const units = nilai / increment;
    if (rounding.method === 'ceil') return Math.ceil(units) * increment;
    if (rounding.method === 'nearest') return Math.round(units) * increment;
    return Math.floor(units) * increment;
},

// Fungsi Sinkronisasi Nama Komponen dari Riwayat Terakhir untuk SEMUA item
async syncAllWithHistory() {
    if (this.items.length === 0) return;

    // 1. Ambil semua ID yang tampil di tabel saat ini
    let idblrincis = this.items.map(item => item.idblrinci);

    try {
        // 2. Panggil API ke Backend
        const response = await fetch('/api/get-riwayat-komponen', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ idblrincis: idblrincis })
        });

        if (!response.ok) throw new Error('Gagal mengambil data riwayat');

        const data = await response.json();
        let updatedCount = 0;
        console.log('Data Riwayat:', data);
        // 3. Loop SEMUA item dan ganti namanya jika data riwayat tersedia
        this.items.forEach(item => {
            if (data[item.idblrinci]) {
                item.namakomponen = data[item.idblrinci].namakomponen;
                item.harga_satuan = data[item.idblrinci].harga_satuan;
                updatedCount++;
            }
        });

        // 4. Notifikasi
        if (updatedCount > 0) {
            alert(updatedCount + ' komponen berhasil disesuaikan namanya dengan riwayat terakhir.');
        } else {
            alert('Tidak ditemukan riwayat pembelanjaan untuk komponen-komponen ini.');
        }

    } catch (error) {
        console.error('Error:', error);
        alert('Terjadi kesalahan saat menyinkronkan data.');
    }
},

roundAllPrices() {
    if (confirm('Bulatkan semua harga satuan sesuai aturan sekolah?')) {
        this.items.forEach(item => {
            if (item.harga_satuan) {
                item.harga_satuan = this.calculateRounding(item.harga_satuan);
            }
        });
        this.calculateTotal();
    }
},

roundItem(index) {
    const item = this.items[index];
    if (item && item.harga_satuan) {
        item.harga_satuan = this.calculateRounding(item.harga_satuan);
        this.calculateTotal();
    }
},
            // Tambahkan fungsi pendukung lainnya (removeItem, addPajak, dll) di sini...
            addPajak() { this.pajaks.push({ id_master: '', nominal: 0 }); },
            removePajak(index) { this.pajaks.splice(index, 1); this.calculateTotal(); },
            removeItem(index) { this.items.splice(index, 1); this.calculateTotal(); },
            validateVolume(item) {
                if (parseFloat(item.volume) > parseFloat(item.max_volume)) {
                    alert(`Maksimal volume adalah ${item.max_volume}`);
                    item.volume = item.max_volume;
                }
            }
        }
    }

    document.addEventListener('alpine:init', () => {
        Alpine.data('rekananDropdown', (config = {}) => ({
            open: false,
            search: '',
            selectedId: config.initialId || '',
            selectedName: config.initialName || '',
            rekanans: [],
            isLoading: false,

            init() {
                this.fetchData();
            },

            async fetchData() {
                this.isLoading = true;
                try {
                    // Pastikan menggunakan encodeURIComponent untuk keamanan karakter khusus
                    const query = encodeURIComponent(this.search);
                    const response = await fetch(`/api/rekanan?q=${query}`);

                    if (!response.ok) throw new Error('Network response bad');
                    this.rekanans = await response.json();
                } catch (error) {
                    console.error('Gagal mengambil data rekanan:', error);
                } finally {
                    this.isLoading = false;
                }
            },

            selectRekanan(rekanan) {
                this.selectedId = rekanan.id;
                this.selectedName = rekanan.nama_rekanan;
                this.open = false;
                this.search = '';
            }
        }));
    });
    </script>
</x-app-layout>
