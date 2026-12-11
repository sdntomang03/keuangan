<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-600 dark:text-indigo-400">
                    Pengaturan Instansi <span class="mx-1 text-gray-400">/</span> Keuangan
                </p>
                <h2 class="mt-1 font-bold text-2xl text-gray-900 dark:text-gray-100 leading-tight">
                    Aturan Pembulatan Harga
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Atur cara harga satuan dibulatkan saat input dan edit belanja.
                </p>
            </div>
            <a href="{{ route('sekolah.index') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition shadow-sm">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Kembali ke Pengaturan Instansi
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="flex items-start gap-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 p-4 text-sm text-emerald-800 dark:text-emerald-200">
                    <svg class="w-5 h-5 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900 p-4 text-sm text-red-800 dark:text-red-200">
                    <p class="font-bold mb-1">Periksa kembali pengaturan:</p>
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-5 sm:p-6 flex items-start gap-4">
                    <div class="w-11 h-11 shrink-0 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h16M4 12h16M4 17h16M8 4v6m8 4v6" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-bold text-gray-900 dark:text-gray-100">Pilih cakupan aturan</h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            Aturan berlaku untuk sekolah ini dan tahun yang dipilih. Pilih semua jenis anggaran untuk
                            aturan bersama, atau pilih satu jenis untuk membuat pengecualian.
                        </p>
                    </div>
                </div>

                <form method="GET" action="{{ route('sekolah.pembulatan') }}"
                    class="grid grid-cols-1 sm:grid-cols-2 gap-4 px-5 sm:px-6 pb-6">
                    <div class="space-y-1.5">
                        <label for="tahun" class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            Tahun Anggaran
                        </label>
                        <select id="tahun" name="tahun" onchange="this.form.elements['jenis'].value='*'; this.form.submit()"
                            class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($years as $year)
                                <option value="{{ $year }}" @selected($tahun === $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label for="jenis" class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            Cakupan Jenis Anggaran
                        </label>
                        <select id="jenis" name="jenis" onchange="this.form.submit()"
                            class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="*" @selected($jenis === '*')>Semua jenis anggaran</option>
                            @foreach ($types as $type)
                                <option value="{{ $type }}" @selected($jenis === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </section>

            <form method="POST" action="{{ route('sekolah.pembulatan.update') }}"
                x-data="{
                    rules: @js(old('rules', $configuration['rules'])) || [],
                    fallbackIncrement: @js(old('fallback_increment', $configuration['fallback']['increment'])),
                    fallbackMethod: @js(old('fallback_method', $configuration['fallback']['method'])),
                    previewAmount: 266993,
                    matchingRule() {
                        const amount = Number(this.previewAmount) || 0;
                        return this.rules.find(rule => {
                            if (rule.min_price === '' || !Number.isFinite(Number(rule.min_price))) return false;
                            return amount >= Number(rule.min_price) &&
                                (rule.max_price === null || rule.max_price === '' || amount <= Number(rule.max_price));
                        });
                    },
                    previewResult() {
                        const amount = Number(this.previewAmount) || 0;
                        if (amount < 0) return amount;
                        const rule = this.matchingRule();
                        const increment = Number(rule ? rule.increment : this.fallbackIncrement);
                        const method = rule ? rule.method : this.fallbackMethod;
                        if (!Number.isFinite(increment) || increment <= 0) return amount;
                        const units = amount / increment;
                        if (method === 'ceil') return Math.ceil(units) * increment;
                        if (method === 'nearest') return Math.round(units) * increment;
                        return Math.floor(units) * increment;
                    },
                    previewInfo() {
                        const rule = this.matchingRule();
                        const increment = Number(rule ? rule.increment : this.fallbackIncrement);
                        const method = rule ? rule.method : this.fallbackMethod;
                        const labels = { floor: 'Ke bawah', nearest: 'Terdekat', ceil: 'Ke atas' };
                        const range = rule
                            ? 'Rentang ' + this.formatCurrency(rule.min_price) + ' - ' +
                                (rule.max_price === null || rule.max_price === '' ? 'tanpa batas' : this.formatCurrency(rule.max_price))
                            : 'Aturan fallback';
                        return range +
                            ' - Kelipatan ' + this.formatCurrency(increment) + ' - ' + (labels[method] || 'Ke bawah');
                    },
                    formatCurrency(value) {
                        return new Intl.NumberFormat('id-ID', {
                            style: 'currency',
                            currency: 'IDR',
                            maximumFractionDigits: 0
                        }).format(Number(value) || 0);
                    }
                }"
                class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                @csrf
                @method('PUT')
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="anggaran_type" value="{{ $jenis }}">

                <div class="p-5 sm:p-6 border-b border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                            {{ $jenis === '*' ? 'Semua jenis anggaran' : $jenis }} <span class="mx-1 text-gray-400">·</span> {{ $tahun }}
                        </p>
                        <h3 class="mt-1 text-lg font-bold text-gray-900 dark:text-gray-100">Konfigurasi pembulatan</h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $sourceLabel }}</p>
                    </div>
                    <span class="inline-flex items-center gap-2 self-start sm:self-center px-3 py-1.5 rounded-full bg-gray-100 dark:bg-gray-700 text-xs font-semibold text-gray-700 dark:text-gray-200">
                        <span class="w-2 h-2 rounded-full {{ $hasExactConfiguration ? 'bg-emerald-500' : ($configuration['source'] === 'all' ? 'bg-indigo-500' : 'bg-amber-500') }}"></span>
                        {{ $hasExactConfiguration ? 'Aturan khusus tersimpan' : ($configuration['source'] === 'all' ? 'Mengikuti aturan bersama' : 'Menggunakan aturan bawaan') }}
                    </span>
                </div>

                <div class="p-5 sm:p-6 space-y-8">
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
                        <section class="rounded-2xl border border-indigo-100 dark:border-indigo-900 bg-indigo-50/70 dark:bg-indigo-950/30 p-5">
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 shrink-0 rounded-lg bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shadow-sm">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.21 0-4 1.12-4 2.5S9.79 13 12 13s4 1.12 4 2.5S14.21 18 12 18m0-10V6m0 2v10m0 0v2m8-8a8 8 0 11-16 0 8 8 0 0116 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-900 dark:text-gray-100">Aturan fallback</h4>
                                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                        Dipakai jika harga tidak masuk ke rentang mana pun.
                                    </p>
                                </div>
                            </div>
                            <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="fallback_increment" class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300 mb-1.5">
                                        Kelipatan (Rp)
                                    </label>
                                    <input id="fallback_increment" type="number" min="1" step="1"
                                        name="fallback_increment" x-model.number="fallbackIncrement" required
                                        class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                                <div>
                                    <label for="fallback_method" class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300 mb-1.5">
                                        Metode
                                    </label>
                                    <select id="fallback_method" name="fallback_method" x-model="fallbackMethod" required
                                        class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500">
                                        <option value="floor">Ke bawah</option>
                                        <option value="nearest">Terdekat</option>
                                        <option value="ceil">Ke atas</option>
                                    </select>
                                </div>
                            </div>
                        </section>

                        <section class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h4 class="font-bold text-gray-900 dark:text-gray-100">Pratinjau pembulatan</h4>
                                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Uji aturan sebelum disimpan.</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-white dark:bg-gray-800 text-[11px] font-bold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                    Contoh
                                </span>
                            </div>
                            <label for="preview_amount" class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300 mt-4 mb-1.5">
                                Harga yang diuji (Rp)
                            </label>
                            <input id="preview_amount" type="number" min="0" step="1" x-model.number="previewAmount"
                                class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500">
                            <div class="mt-4 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400" x-text="previewInfo()"></p>
                                    <p class="mt-1 text-2xl font-black text-indigo-700 dark:text-indigo-300"
                                        x-text="formatCurrency(previewResult())"></p>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Hasil pratinjau belum mengubah data belanja.</p>
                            </div>
                        </section>
                    </div>

                    <section>
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
                            <div>
                                <h4 class="font-bold text-gray-900 dark:text-gray-100">Rentang harga</h4>
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                    Batas minimum dan maksimum termasuk dalam rentang. Rentang tidak boleh tumpang tindih.
                                </p>
                            </div>
                            <button type="button" @click="rules.push({ min_price: '', max_price: null, increment: 1000, method: 'floor' })"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-sm transition">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14" />
                                </svg>
                                Tambah rentang
                            </button>
                        </div>

                        <div class="space-y-3">
                            <template x-for="(rule, index) in rules" :key="index">
                                <div class="rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                                    <div class="px-4 py-3 bg-gray-50 dark:bg-gray-900/60 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between gap-3">
                                        <h5 class="text-sm font-bold text-gray-800 dark:text-gray-100">
                                            Rentang <span x-text="index + 1"></span>
                                        </h5>
                                        <button type="button" @click="rules.splice(index, 1)"
                                            :aria-label="`Hapus rentang ${index + 1}`"
                                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 7h12m-10 0V5h8v2m-7 4v6m6-6v6M5 7l1 14h12l1-14" />
                                            </svg>
                                            Hapus
                                        </button>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 p-4">
                                    <div>
                                        <label :for="`range-min-${index}`" class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300 mb-1.5">
                                            Minimum harga (Rp)
                                        </label>
                                        <input :id="`range-min-${index}`" type="number" min="0" step="1" required
                                            :name="`rules[${index}][min_price]`" x-model.number="rule.min_price"
                                            class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label :for="`range-max-${index}`" class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300 mb-1.5">
                                            Maksimum harga (Rp)
                                        </label>
                                        <input :id="`range-max-${index}`" type="number" min="0" step="1"
                                            :name="`rules[${index}][max_price]`" x-model="rule.max_price"
                                            placeholder="Tanpa batas"
                                            class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label :for="`range-increment-${index}`" class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300 mb-1.5">
                                            Kelipatan pembulatan (Rp)
                                        </label>
                                        <input :id="`range-increment-${index}`" type="number" min="1" step="1" required
                                            :name="`rules[${index}][increment]`" x-model.number="rule.increment"
                                            class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label :for="`range-method-${index}`" class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300 mb-1.5">
                                            Metode pembulatan
                                        </label>
                                        <select :id="`range-method-${index}`" :name="`rules[${index}][method]`" x-model="rule.method" required
                                            class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500">
                                            <option value="floor">Ke bawah</option>
                                            <option value="nearest">Terdekat</option>
                                            <option value="ceil">Ke atas</option>
                                        </select>
                                    </div>
                                    </div>
                                </div>
                            </template>
                            <div x-show="rules.length === 0"
                                class="rounded-2xl border-2 border-dashed border-gray-300 dark:border-gray-600 p-8 text-center">
                                <p class="font-semibold text-gray-700 dark:text-gray-200">Belum ada rentang harga</p>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Semua harga akan memakai aturan fallback. Tambahkan rentang jika dibutuhkan.
                                </p>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="px-5 sm:px-6 py-4 bg-gray-50 dark:bg-gray-900/50 border-t border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    @if ($hasExactConfiguration)
                        <button form="delete-rounding-settings" type="submit"
                            class="px-4 py-2.5 rounded-xl border border-red-200 dark:border-red-900 text-red-700 dark:text-red-300 hover:bg-red-50 dark:hover:bg-red-950/40 text-sm font-semibold transition">
                            Hapus Aturan Khusus
                        </button>
                    @else
                        <span></span>
                    @endif
                    <button type="submit"
                        class="inline-flex justify-center items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-sm transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Simpan pengaturan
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
