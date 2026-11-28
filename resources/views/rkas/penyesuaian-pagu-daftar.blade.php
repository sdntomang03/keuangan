<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">Daftar Pergeseran/Perubahan Pagu</h2>
            <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-bold text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200">
                {{ strtoupper($anggaran->singkatan) }} {{ $anggaran->tahun }}
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-xl bg-white p-5 shadow-sm dark:bg-gray-800">
                @if (session('success'))
                    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-200">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200">
                        {{ session('error') }}
                    </div>
                @endif
                <form method="GET" action="{{ route('rkas.penyesuaian-pagu.daftar') }}" class="flex flex-wrap items-end gap-4">
                    <div class="w-full max-w-xs">
                        <label for="tw" class="mb-1 block text-sm font-bold text-gray-700 dark:text-gray-200">Tampilkan triwulan</label>
                        <select id="tw" name="tw"
                            class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                            <option value="semua" {{ (string) $twDipilih === 'semua' ? 'selected' : '' }}>Semua triwulan</option>
                            <option value="0" {{ (string) $twDipilih === '0' ? 'selected' : '' }}>Tahunan / belum ditentukan</option>
                            @foreach (range(1, 4) as $tw)
                                <option value="{{ $tw }}" {{ (string) $twDipilih === (string) $tw ? 'selected' : '' }}>TW {{ $tw }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-indigo-700">
                        Tampilkan
                    </button>
                    <a href="{{ route('rkas.penyesuaian-pagu.daftar.export', ['tw' => $twDipilih]) }}"
                        class="rounded-lg border border-green-300 px-5 py-2.5 text-sm font-bold text-green-700 hover:bg-green-50 dark:border-green-700 dark:text-green-300 dark:hover:bg-gray-700">
                        Export Excel
                    </a>
                    <a href="{{ route('rkas.penyesuaian-pagu') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-bold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                        Buat Penyesuaian
                    </a>
                    <a href="{{ route('rkas.penyesuaian-pagu.tw') }}" class="rounded-lg border border-indigo-300 px-5 py-2.5 text-sm font-bold text-indigo-700 hover:bg-indigo-50 dark:border-indigo-700 dark:text-indigo-300 dark:hover:bg-gray-700">
                        Lihat Pagu TW Hasil Penyesuaian
                    </a>
                </form>
                <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                    Triwulan aktif sekolah saat ini: {{ $twAktif ? 'TW '.$twAktif : 'tahunan / belum ditentukan' }}.
                </p>
            </section>

            <section class="overflow-hidden rounded-xl bg-white shadow-sm dark:bg-gray-800">
                <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                    <h3 class="font-bold text-gray-900 dark:text-white">Rekap Kode Rekening</h3>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Total pagu yang dapat digeser/diubah untuk triwulan yang ditampilkan.
                    </p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="px-4 py-3 text-left">Kode rekening</th>
                                <th class="px-4 py-3 text-left">Akun</th>
                                <th class="px-4 py-3 text-right">Pagu dapat digeser/diubah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse ($rekeningRekap as $rekening)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-semibold text-gray-900 dark:text-white">{{ $rekening['kode'] }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $rekening['singkat'] }}</td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900 dark:text-white">
                                        Rp{{ number_format((float) $rekening['total'], 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                        Belum ada rekap rekening untuk triwulan yang dipilih.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($komponenBerubah->isNotEmpty())
                <section class="overflow-hidden rounded-xl bg-white shadow-sm dark:bg-gray-800">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                        <div>
                            <h3 class="font-bold text-gray-900 dark:text-white">Daftar Komponen Terdampak</h3>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Pilih komponen untuk membandingkan qty dan pagu awal/akhir per bulan yang tersimpan bersama catatan penyesuaian.
                            </p>
                        </div>
                        @can('kelola-anggaran')
                            <div class="flex flex-wrap gap-2">
                                <form id="hapus-komponen-massal" action="{{ route('rkas.penyesuaian-pagu.komponen.bulk-destroy') }}" method="POST"
                                    onsubmit="return confirm('Hapus semua komponen yang dicentang pada triwulan yang ditampilkan?');">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="tw" value="{{ $twDipilih }}">
                                    <button type="submit"
                                        class="rounded-lg border border-red-300 px-4 py-2 text-xs font-bold text-red-700 hover:bg-red-50 dark:border-red-800 dark:text-red-300 dark:hover:bg-red-900/30">
                                        Hapus yang dipilih
                                    </button>
                                </form>
                                <form action="{{ route('rkas.penyesuaian-pagu.komponen.bulk-destroy') }}" method="POST"
                                    onsubmit="return confirm('Hapus SEMUA perubahan komponen pada {{ (string) $twDipilih === 'semua' ? 'semua triwulan' : ((string) $twDipilih === '0' ? 'tahunan / belum ditentukan' : 'TW '.$twDipilih) }}? Tindakan ini tidak dapat dibatalkan.');">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="tw" value="{{ $twDipilih }}">
                                    <input type="hidden" name="hapus_semua" value="1">
                                    <button type="submit"
                                        class="rounded-lg bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-700">
                                        Hapus semua pada triwulan
                                    </button>
                                </form>
                            </div>
                        @endcan
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-700 dark:text-gray-300">
                                <tr>
                                    @can('kelola-anggaran')
                                        <th class="px-4 py-3 text-center">
                                            <input id="pilih-semua-komponen" type="checkbox" aria-label="Pilih semua komponen"
                                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                        </th>
                                    @endcan
                                    <th class="px-4 py-3 text-left">Komponen</th>
                                    <th class="px-4 py-3 text-left">Kegiatan</th>
                                    <th class="px-4 py-3 text-center">Jenis perubahan</th>
                                    <th class="px-4 py-3 text-center">Bulan terdampak</th>
                                    <th class="px-4 py-3 text-center">Detail</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                @foreach ($komponenBerubah as $idblrinci => $komponen)
                                    @php
                                        $modalId = 'komponen-perubahan-'.md5((string) $idblrinci);
                                        $bulanBerubah = $komponen['bulan']->where('berubah', true)->count();
                                    @endphp
                                    <tr>
                                        @can('kelola-anggaran')
                                            <td class="px-4 py-3 text-center">
                                                <input type="checkbox" name="idblrinci[]" value="{{ $idblrinci }}"
                                                    form="hapus-komponen-massal" aria-label="Pilih komponen {{ $idblrinci }}"
                                                    class="pilih-komponen rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                            </td>
                                        @endcan
                                        <td class="px-4 py-3">
                                            <span class="block font-semibold text-gray-900 dark:text-white">
                                                {{ $komponen['rkas']?->namakomponen ?? $komponen['rincis']->first()->namakomponen ?? 'Komponen tanpa nama' }}
                                            </span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">{{ $idblrinci }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                            {{ $komponen['rkas']?->kegiatan?->namagiat ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-center text-sm text-gray-700 dark:text-gray-300">{{ $komponen['jenis'] }}</td>
                                        <td class="px-4 py-3 text-center text-sm text-gray-700 dark:text-gray-300">{{ $bulanBerubah }} dari 12</td>
                                        <td class="px-4 py-3 text-center">
                                            <button type="button" onclick="document.getElementById('{{ $modalId }}').showModal()"
                                                class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                                Lihat qty bulanan
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
                @foreach ($komponenBerubah as $idblrinci => $komponen)
                    @php $modalId = 'komponen-perubahan-'.md5((string) $idblrinci); @endphp
                    <dialog id="{{ $modalId }}" class="w-11/12 max-w-5xl rounded-xl p-0 shadow-xl backdrop:bg-gray-900/60">
                        <div class="flex items-start justify-between gap-4 border-b border-gray-200 p-5 dark:border-gray-700">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                                    {{ $komponen['rkas']?->namakomponen ?? $komponen['rincis']->first()->namakomponen ?? 'Komponen tanpa nama' }}
                                </h3>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    ID {{ $idblrinci }} · Satuan {{ $komponen['rkas']?->satuan ?? $komponen['rincis']->first()->satuan ?? '-' }}
                                </p>
                            </div>
                            <button type="button" onclick="document.getElementById('{{ $modalId }}').close()"
                                class="rounded-lg px-3 py-1 text-xl text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700"
                                aria-label="Tutup modal">&times;</button>
                        </div>
                        <div class="max-h-[70vh] space-y-5 overflow-y-auto p-5">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-700 dark:text-gray-300">
                                        <tr>
                                            <th class="px-4 py-3 text-left">Bulan</th>
                                            <th class="px-4 py-3 text-right">Qty awal</th>
                                            <th class="px-4 py-3 text-right">Qty akhir</th>
                                            <th class="px-4 py-3 text-right">Pagu awal</th>
                                            <th class="px-4 py-3 text-right">Pagu akhir</th>
                                            <th class="px-4 py-3 text-right">Selisih pagu</th>
                                            <th class="px-4 py-3 text-right">Selisih nilai pagu</th>
                                            <th class="px-4 py-3 text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                        @foreach ($komponen['bulan'] as $barisBulan)
                                            <tr class="{{ $barisBulan['berubah'] ? 'bg-indigo-50/70 dark:bg-indigo-900/20' : '' }}">
                                                <td class="px-4 py-3 text-sm font-semibold text-gray-900 dark:text-white">Bulan {{ $barisBulan['nomor'] }}</td>
                                                <td class="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-300">
                                                    {{ number_format($barisBulan['qty_awal'], 2, ',', '.') }} {{ $komponen['rkas']?->satuan ?? $komponen['rincis']->first()->satuan }}
                                                </td>
                                                <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900 dark:text-white">
                                                    {{ number_format($barisBulan['qty_perubahan'], 2, ',', '.') }} {{ $komponen['rkas']?->satuan ?? $komponen['rincis']->first()->satuan }}
                                                </td>
                                                <td class="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-300">
                                                    Rp{{ number_format($barisBulan['pagu_awal'], 0, ',', '.') }}
                                                </td>
                                                <td class="whitespace-nowrap px-4 py-3 text-right text-sm font-semibold text-gray-900 dark:text-white">
                                                    Rp{{ number_format($barisBulan['pagu_akhir'], 0, ',', '.') }}
                                                </td>
                                                <td class="px-4 py-3 text-right text-sm {{ $barisBulan['qty_perubahan'] < $barisBulan['qty_awal'] ? 'text-blue-700 dark:text-blue-300' : ($barisBulan['qty_perubahan'] > $barisBulan['qty_awal'] ? 'text-green-700 dark:text-green-300' : 'text-gray-500') }}">
                                                    {{ $barisBulan['qty_perubahan'] > $barisBulan['qty_awal'] ? '+' : '' }}{{ number_format($barisBulan['qty_perubahan'] - $barisBulan['qty_awal'], 2, ',', '.') }}
                                                </td>
                                                <td class="whitespace-nowrap px-4 py-3 text-right text-sm font-semibold text-gray-900 dark:text-white">
                                                    {{ $barisBulan['selisih_pagu'] > 0 ? '+' : ($barisBulan['selisih_pagu'] < 0 ? '-' : '') }}Rp{{ number_format(abs($barisBulan['selisih_pagu']), 0, ',', '.') }}
                                                </td>
                                                <td class="px-4 py-3 text-center text-xs">
                                                    @if ($barisBulan['berubah'])
                                                        <span class="rounded-full bg-indigo-100 px-2 py-1 font-bold text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200">Berubah</span>
                                                    @else
                                                        <span class="text-gray-400">Tetap</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @can('kelola-anggaran')
                                <div class="border-t border-gray-200 pt-4 dark:border-gray-700">
                                    <h4 class="mb-3 text-sm font-bold text-gray-900 dark:text-white">Catatan perubahan tersimpan</h4>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($komponen['rincis'] as $rinci)
                                            <form action="{{ route('rkas.penyesuaian-pagu.rinci.destroy', $rinci) }}" method="POST"
                                                onsubmit="return confirm('Hapus rincian bulan ini? Komponen baru bisa diproses kembali setelah seluruh rincian bulannya dihapus.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-50 dark:border-red-800 dark:text-red-300 dark:hover:bg-red-900/30">
                                                    Hapus rincian bulan {{ $rinci->bulan }}
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                    <form class="mt-4 border-t border-gray-200 pt-4 dark:border-gray-700"
                                        action="{{ route('rkas.penyesuaian-pagu.komponen.destroy', $idblrinci) }}" method="POST"
                                        onsubmit="return confirm('Hapus seluruh perubahan komponen ini pada {{ (string) $twDipilih === 'semua' ? 'semua triwulan' : ((string) $twDipilih === '0' ? 'tahunan' : 'TW '.$twDipilih) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="tw" value="{{ $twDipilih }}">
                                        <button type="submit"
                                            class="rounded-lg bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-700">
                                            Hapus seluruh perubahan komponen
                                        </button>
                                    </form>
                                </div>
                            @endcan
                        </div>
                        <div class="flex justify-end border-t border-gray-200 p-4 dark:border-gray-700">
                            <button type="button" onclick="document.getElementById('{{ $modalId }}').close()"
                                class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                                Tutup
                            </button>
                        </div>
                    </dialog>
                @endforeach
            @else
                <div class="rounded-xl bg-white p-8 text-center text-gray-500 shadow-sm dark:bg-gray-800 dark:text-gray-400">
                    Belum ada catatan pergeseran/perubahan untuk triwulan yang dipilih.
                </div>
            @endif
        </div>
    </div>
    <script>
        var pilihSemuaKomponen = document.getElementById('pilih-semua-komponen');
        if (pilihSemuaKomponen) {
            pilihSemuaKomponen.addEventListener('change', function () {
                document.querySelectorAll('.pilih-komponen').forEach((checkbox) => {
                    checkbox.checked = this.checked;
                });
            });
        }
    </script>
</x-app-layout>
