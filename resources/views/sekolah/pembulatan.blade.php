<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Pengaturan Pembulatan Harga
            </h2>
            <a href="{{ route('sekolah.index') }}"
                class="inline-flex items-center justify-center px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                Kembali ke Pengaturan Instansi
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="rounded-lg bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 p-4 text-sm text-green-800 dark:text-green-200">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 p-4 text-sm text-red-800 dark:text-red-200">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
                <h3 class="font-bold text-gray-800 dark:text-gray-100">Pilih cakupan aturan</h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    Aturan dipisahkan per sekolah dan tahun anggaran. Anda dapat menerapkannya untuk semua jenis
                    anggaran atau membuat aturan khusus untuk satu jenis.
                </p>

                <form method="GET" action="{{ route('sekolah.pembulatan') }}"
                    class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="tahun" class="block text-xs font-bold uppercase text-gray-600 dark:text-gray-300 mb-1">
                            Tahun Anggaran
                        </label>
                        <select id="tahun" name="tahun" onchange="this.form.elements['jenis'].value='*'; this.form.submit()"
                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                            @foreach ($years as $year)
                                <option value="{{ $year }}" @selected($tahun === $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jenis" class="block text-xs font-bold uppercase text-gray-600 dark:text-gray-300 mb-1">
                            Jenis Anggaran
                        </label>
                        <select id="jenis" name="jenis" onchange="this.form.submit()"
                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                            <option value="*" @selected($jenis === '*')>Semua jenis anggaran</option>
                            @foreach ($types as $type)
                                <option value="{{ $type }}" @selected($jenis === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </section>

            <form method="POST" action="{{ route('sekolah.pembulatan.update') }}"
                x-data="{ rules: @js(old('rules', $configuration['rules'])) }"
                class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                @csrf
                @method('PUT')
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="anggaran_type" value="{{ $jenis }}">

                <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="font-bold text-gray-800 dark:text-gray-100">Aturan harga</h3>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $sourceLabel }}</p>
                </div>

                <div class="p-6 space-y-6">
                    <div class="rounded-lg border border-indigo-100 dark:border-indigo-900 bg-indigo-50 dark:bg-indigo-950/30 p-4">
                        <h4 class="text-sm font-bold text-indigo-900 dark:text-indigo-200">Aturan fallback</h4>
                        <p class="mt-1 text-xs text-indigo-800 dark:text-indigo-300">
                            Digunakan jika harga tidak termasuk dalam rentang mana pun.
                        </p>
                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="fallback_increment" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                    Kelipatan pembulatan (Rp)
                                </label>
                                <input id="fallback_increment" type="number" min="1" step="1"
                                    name="fallback_increment" value="{{ old('fallback_increment', $configuration['fallback']['increment']) }}"
                                    required
                                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                            </div>
                            <div>
                                <label for="fallback_method" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                    Metode pembulatan
                                </label>
                                <select id="fallback_method" name="fallback_method" required
                                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                                    <option value="floor" @selected(old('fallback_method', $configuration['fallback']['method']) === 'floor')>Ke bawah</option>
                                    <option value="nearest" @selected(old('fallback_method', $configuration['fallback']['method']) === 'nearest')>Terdekat</option>
                                    <option value="ceil" @selected(old('fallback_method', $configuration['fallback']['method']) === 'ceil')>Ke atas</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
                            <div>
                                <h4 class="text-sm font-bold text-gray-800 dark:text-gray-100">Rentang harga</h4>
                                <p class="text-xs text-gray-600 dark:text-gray-400">
                                    Batas minimum dan maksimum termasuk dalam rentang. Kosongkan maksimum untuk tanpa batas.
                                </p>
                            </div>
                            <button type="button" @click="rules.push({ min_price: '', max_price: null, increment: 1000, method: 'floor' })"
                                class="inline-flex justify-center px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">
                                Tambah Rentang
                            </button>
                        </div>

                        <div class="space-y-3">
                            <template x-for="(rule, index) in rules" :key="index">
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Minimum (Rp)</label>
                                        <input type="number" min="0" step="1" required
                                            :name="`rules[${index}][min_price]`" x-model="rule.min_price"
                                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Maksimum (Rp)</label>
                                        <input type="number" min="0" step="1"
                                            :name="`rules[${index}][max_price]`" x-model="rule.max_price"
                                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kelipatan (Rp)</label>
                                        <input type="number" min="1" step="1" required
                                            :name="`rules[${index}][increment]`" x-model="rule.increment"
                                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Metode</label>
                                        <select :name="`rules[${index}][method]`" x-model="rule.method" required
                                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                                            <option value="floor">Ke bawah</option>
                                            <option value="nearest">Terdekat</option>
                                            <option value="ceil">Ke atas</option>
                                        </select>
                                    </div>
                                    <div class="flex items-end">
                                        <button type="button" @click="rules.splice(index, 1)"
                                            class="w-full px-3 py-2 rounded-lg border border-red-200 dark:border-red-900 text-red-700 dark:text-red-300 hover:bg-red-50 dark:hover:bg-red-950/40 text-sm font-semibold">
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            </template>
                            <p x-show="rules.length === 0" class="text-sm text-gray-500 dark:text-gray-400">
                                Belum ada rentang; semua harga akan memakai aturan fallback.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-900/50 border-t border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row sm:justify-between gap-3">
                    @if ($hasExactConfiguration)
                        <button form="delete-rounding-settings" type="submit"
                            class="px-4 py-2 rounded-lg border border-red-300 dark:border-red-800 text-red-700 dark:text-red-300 hover:bg-red-50 dark:hover:bg-red-950/40 text-sm font-semibold">
                            Hapus Aturan Khusus
                        </button>
                    @else
                        <span></span>
                    @endif
                    <button type="submit"
                        class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold">
                        Simpan Aturan
                    </button>
                </div>
            </form>

            @if ($hasExactConfiguration)
                <form id="delete-rounding-settings" method="POST" action="{{ route('sekolah.pembulatan.destroy') }}"
                    onsubmit="return confirm('Hapus aturan ini dan kembali menggunakan aturan bersama atau bawaan?')">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <input type="hidden" name="anggaran_type" value="{{ $jenis }}">
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
