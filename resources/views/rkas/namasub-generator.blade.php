<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Generator Namasub RKAS
            </h2>
            <a href="{{ route('rkas.index') }}"
                class="inline-flex justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                Kembali ke RKAS
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-screen-2xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-indigo-900 dark:border-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-100">
                <p class="text-sm font-semibold">Anggaran aktif</p>
                <p class="mt-1 text-sm">
                    {{ $anggaranAktif->nama_anggaran ?? 'Anggaran' }}
                    ({{ strtoupper($anggaranAktif->singkatan ?? '-') }} {{ $anggaranAktif->tahun ?? '-' }})
                </p>
                <p class="mt-2 text-xs">
                    Hasil hanya dapat disimpan ke komponen RKAS dalam anggaran aktif ini.
                </p>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
                <label for="html-namasub-input" class="mb-2 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                    HTML laporan RKAS
                </label>
                <textarea id="html-namasub-input" rows="12"
                    class="w-full rounded-lg border-gray-300 font-mono text-xs dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"
                    placeholder="Tempel HTML laporan RKAS di sini"></textarea>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <button id="btn-generate-namasub" type="button" onclick="generateNamasubPreview()"
                        class="rounded-lg bg-purple-600 px-5 py-2 font-semibold text-white hover:bg-purple-700 disabled:cursor-not-allowed disabled:opacity-60">
                        Generate Preview dengan AI
                    </button>
                    <span id="status-generate-namasub" class="text-sm text-gray-600 dark:text-gray-300" role="status" aria-live="polite"></span>
                </div>
            </section>

            <section id="preview-namasub-container" class="overflow-hidden rounded-lg bg-white shadow-sm dark:bg-gray-800" hidden>
                <div class="flex flex-col gap-3 border-b border-gray-200 p-6 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Pratinjau namasub</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-300">Periksa hasil AI, edit bila perlu, lalu pilih baris yang akan disimpan.</p>
                    </div>
                    <button id="btn-save-namasub" type="button" onclick="saveGeneratedNamasub()"
                        class="rounded-lg bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60">
                        Simpan Pilihan
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1000px] divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500 dark:bg-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="p-3">Simpan</th>
                                <th class="p-3">Komponen RKAS</th>
                                <th class="p-3">Pasangan HTML</th>
                                <th class="p-3">Namasub lama</th>
                                <th class="p-3">Namasub hasil generate</th>
                            </tr>
                        </thead>
                        <tbody id="preview-namasub-rows" class="divide-y divide-gray-200 dark:divide-gray-700"></tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <script>
        async function generateNamasubPreview() {
            const button = document.getElementById('btn-generate-namasub');
            const html = document.getElementById('html-namasub-input').value.trim();
            const status = document.getElementById('status-generate-namasub');
            const preview = document.getElementById('preview-namasub-container');

            if (!html) {
                status.textContent = 'Tempel HTML laporan RKAS terlebih dahulu.';
                return;
            }

            button.disabled = true;
            status.textContent = 'AI sedang mencocokkan komponen dengan anggaran aktif...';
            preview.hidden = true;

            try {
                const response = await fetch('{{ route('rkas.namasub.generate') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ html })
                });
                const result = await response.json();

                if (!response.ok) {
                    throw new Error(result.message || 'Gagal membuat preview namasub.');
                }

                if (!result.updates.length) {
                    status.textContent = `AI tidak menemukan pasangan yang cukup cocok. HTML: ${result.source_count} komponen; RKAS aktif: ${result.rkas_count}.`;
                    return;
                }

                preview.dataset.anggaranId = result.anggaran_id;
                renderNamasubPreview(result.updates);
                preview.hidden = false;
                status.textContent = `${result.updates.length} namasub berhasil dibuat dari ${result.source_count} komponen HTML untuk tahun ${result.tahun}. Periksa hasil sebelum menyimpan.`;
            } catch (error) {
                status.textContent = error.message || 'Terjadi kesalahan saat generate namasub.';
            } finally {
                button.disabled = false;
            }
        }

        function renderNamasubPreview(updates) {
            const tbody = document.getElementById('preview-namasub-rows');
            tbody.replaceChildren();

            updates.forEach(update => {
                const row = document.createElement('tr');
                row.dataset.rkasId = update.rkas_id;

                const checkCell = document.createElement('td');
                checkCell.className = 'p-3 align-top';
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.checked = true;
                checkbox.className = 'rounded border-gray-300 text-emerald-600';
                checkbox.setAttribute('aria-label', `Simpan namasub untuk ${update.namakomponen || 'komponen'}`);
                checkCell.appendChild(checkbox);

                const componentCell = document.createElement('td');
                componentCell.className = 'p-3 align-top';
                componentCell.textContent = update.namakomponen || '-';

                const sourceCell = document.createElement('td');
                sourceCell.className = 'p-3 align-top';
                sourceCell.textContent = `${update.nama_html || '-'} (${Math.round(update.confidence * 100)}%)`;

                const oldCell = document.createElement('td');
                oldCell.className = 'p-3 align-top text-gray-500';
                oldCell.textContent = update.namasub_lama || '-';

                const generatedCell = document.createElement('td');
                generatedCell.className = 'p-3 align-top';
                const textarea = document.createElement('textarea');
                textarea.rows = 3;
                textarea.maxLength = 2000;
                textarea.value = update.namasub;
                textarea.className = 'w-full min-w-[280px] rounded border-gray-300 text-xs dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100';
                textarea.setAttribute('aria-label', `Namasub hasil generate untuk ${update.namakomponen || 'komponen'}`);
                generatedCell.appendChild(textarea);

                row.append(checkCell, componentCell, sourceCell, oldCell, generatedCell);
                tbody.appendChild(row);
            });
        }

        async function saveGeneratedNamasub() {
            const preview = document.getElementById('preview-namasub-container');
            const button = document.getElementById('btn-save-namasub');
            const status = document.getElementById('status-generate-namasub');
            const updates = Array.from(document.querySelectorAll('#preview-namasub-rows tr'))
                .filter(row => row.querySelector('input[type="checkbox"]').checked)
                .map(row => ({
                    rkas_id: Number(row.dataset.rkasId),
                    namasub: row.querySelector('textarea').value.trim()
                }));

            if (!updates.length) {
                status.textContent = 'Pilih setidaknya satu baris untuk disimpan.';
                return;
            }

            if (!confirm(`Simpan namasub untuk ${updates.length} komponen pada anggaran aktif?`)) {
                return;
            }

            button.disabled = true;

            try {
                const response = await fetch('{{ route('rkas.namasub.save') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        anggaran_id: Number(preview.dataset.anggaranId),
                        updates
                    })
                });
                const result = await response.json();

                if (!response.ok) {
                    throw new Error(result.message || 'Gagal menyimpan namasub.');
                }

                status.textContent = `${result.updated} namasub berhasil disimpan untuk anggaran aktif.`;
            } catch (error) {
                status.textContent = error.message || 'Terjadi kesalahan saat menyimpan namasub.';
            } finally {
                button.disabled = false;
            }
        }
    </script>
</x-app-layout>
