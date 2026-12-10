<x-manual-layout>
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-8">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Komponen Perencanaan</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Daftar komponen bersama untuk seluruh sekolah berdasarkan kode rekening
                    @if($tahunPerencanaan)
                    pada tahun {{ $tahunPerencanaan }}.
                    @else
                    untuk semua tahun.
                    @endif
                </p>
            </div>
            @role('admin')
            <a href="{{ route('rencana.komponen.import') }}"
                class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                Import Komponen
            </a>
            @endrole
        </div>

        <div
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800 mb-6">
            <form method="GET" action="{{ route('rencana.komponen') }}"
                class="flex flex-col gap-4 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="kode_rekening"
                        class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">
                        Kode Rekening
                    </label>
                    <select id="kode_rekening" name="kode_rekening"
                        class="block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                        <option value="">Semua kode rekening</option>
                        @foreach($koreks as $korek)
                        <option value="{{ $korek->kode }}" @selected($kodeRekening===$korek->kode)>
                            {{ $korek->singkat ?? '-' }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex-1">
                    <label for="search" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">
                        Cari Komponen
                    </label>
                    <input id="search" name="search" type="search" value="{{ $search }}"
                        placeholder="Nama, spesifikasi, satuan, atau ID"
                        class="block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                </div>
                <div class="sm:w-48">
                    <label for="per_page" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">
                        Jumlah ditampilkan
                    </label>
                    <select id="per_page" name="per_page"
                        class="block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                        <option value="25" @selected($perPage==='25' )>25 per halaman</option>
                        <option value="50" @selected($perPage==='50' )>50 per halaman</option>
                        <option value="100" @selected($perPage==='100' )>100 per halaman</option>
                        <option value="all" @selected($perPage==='all' )>Semua komponen</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Filter
                    </button>
                    <button type="submit" formmethod="GET" formaction="{{ route('rencana.komponen.download_json') }}"
                        class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                        Download JSON Korek
                    </button>
                    <a href="{{ route('rencana.komponen') }}"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <div
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                    <thead class="bg-slate-50 dark:bg-slate-700/50">
                        <tr class="text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3">Singkatan Rekening</th>
                            <th class="px-5 py-3">Nama Komponen</th>
                            <th class="px-5 py-3">Tahun</th>
                            <th class="px-5 py-3">Spesifikasi</th>
                            <th class="px-5 py-3">Satuan</th>
                            <th class="px-5 py-3 text-right">Harga</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @forelse($komponen as $item)
                        <tr class="text-sm text-slate-700 dark:text-slate-200">
                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="font-semibold">{{ $item->korek->singkat ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-4">{{ $item->nama }}</td>
                            <td class="whitespace-nowrap px-5 py-4">{{ $item->tahun ?: 'Semua Tahun' }}</td>
                            <td class="px-5 py-4">{{ $item->spesifikasi ?: '-' }}</td>
                            <td class="whitespace-nowrap px-5 py-4">{{ $item->satuan ?: '-' }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-right font-semibold">
                                Rp {{ number_format((float) $item->harga, 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">
                                Tidak ada komponen yang cocok dengan pencarian atau filter.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($isPaginated && $komponen->hasPages())
            <div class="border-t border-slate-200 px-5 py-4 dark:border-slate-700">
                {{ $komponen->links() }}
            </div>
            @endif
        </div>
    </div>
</x-manual-layout>
