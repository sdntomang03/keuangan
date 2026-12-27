<x-app-layout>
    <div class="mx-auto max-w-screen-2xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-2xl font-black uppercase tracking-tight text-slate-800 dark:text-white">Hasil Backup JSON</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Tampilkan data backup dalam bentuk tabel yang mudah dibaca.</p>
        </div>

        @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200">{{ session('success') }}</div>
        @endif
        @if(session('error'))
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-semibold text-red-700 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200">{{ session('error') }}</div>
        @endif

        <div class="mb-6 grid gap-4 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                <h2 class="text-sm font-black uppercase text-slate-700 dark:text-slate-200">Import File JSON</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Unggah JSON hasil backup untuk dilihat sebagai tabel.</p>
                <form action="{{ route('admin.backup.results.import') }}" method="POST" enctype="multipart/form-data" class="mt-4 flex gap-3">
                    @csrf
                    <input type="file" name="file_json" accept=".json,application/json" required
                        class="block w-full rounded-lg border border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-700">
                    <button type="submit" class="shrink-0 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white hover:bg-indigo-700">Lihat</button>
                </form>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                <h2 class="text-sm font-black uppercase text-slate-700 dark:text-slate-200">JSON di Server</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Pilih arsip, lihat modul, unduh JSON, atau hapus arsip tersimpan.</p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[320px_minmax(0,1fr)]">
            <aside class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                <h2 class="mb-3 text-sm font-black uppercase tracking-wider text-slate-500">Arsip Server</h2>
                @forelse($archives as $archive)
                @php $archiveName = $archive->getFilename(); @endphp
                <div class="mb-3 rounded-xl border {{ $selectedArchive === $archiveName ? 'border-indigo-300 bg-indigo-50 dark:border-indigo-600 dark:bg-indigo-900/30' : 'border-slate-200 dark:border-slate-600' }} p-3">
                    <a href="{{ route('admin.backup.results', ['archive' => $archiveName]) }}" class="block break-all text-sm font-bold text-slate-700 dark:text-slate-200">
                        {{ $archiveName }}
                    </a>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ \Carbon\Carbon::createFromTimestamp($archive->getMTime())->locale('id')->translatedFormat('d M Y H:i') }}</p>
                    <form action="{{ route('admin.backup.results.archive.delete') }}" method="POST" class="mt-2"
                        onsubmit="return confirm('Hapus arsip ini beserta seluruh JSON modulnya?');">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="archive" value="{{ $archiveName }}">
                        <button type="submit" class="text-xs font-bold text-red-600 hover:text-red-800">Hapus Arsip</button>
                    </form>
                </div>
                @empty
                <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500 dark:bg-slate-700 dark:text-slate-300">Belum ada backup modul di server.</p>
                @endforelse
            </aside>

            <section class="min-w-0 rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
                @if($selectedArchive === '')
                <div class="p-8 text-center text-sm text-slate-500">Pilih arsip server atau impor file JSON.</div>
                @else
                <div class="border-b border-slate-200 p-5 dark:border-slate-700">
                    <p class="break-all text-sm font-bold text-slate-800 dark:text-white">{{ $selectedArchive }}</p>
                    @if($json)
                    <div class="mt-3 grid gap-2 text-xs text-slate-500 sm:grid-cols-4 dark:text-slate-400">
                        <div><span class="font-bold">Modul:</span> {{ $json['module'] ?? '-' }}</div>
                        <div><span class="font-bold">Tahun:</span> {{ $json['tahun'] ?? '-' }}</div>
                        <div><span class="font-bold">Periode:</span> {{ $json['periode'] ?? '-' }}</div>
                        <div><span class="font-bold">Dibuat:</span> {{ $json['generated_at'] ?? '-' }}</div>
                    </div>
                    @endif

                    @if(!str_starts_with($selectedArchive, 'Unggah:') && $availableModules)
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        @foreach($availableModules as $module)
                        <a href="{{ route('admin.backup.results', ['archive' => $selectedArchive, 'module' => $module]) }}"
                            class="rounded-lg px-3 py-1.5 text-xs font-bold {{ $selectedModule === $module ? 'bg-indigo-600 text-white' : 'border border-slate-300 text-slate-600 dark:border-slate-600 dark:text-slate-300' }}">
                            {{ ucfirst($module) }}
                        </a>
                        @endforeach
                        @if($selectedModule)
                        <a href="{{ route('admin.backup.results.download', ['archive' => $selectedArchive, 'module' => $selectedModule]) }}"
                            class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white">Ambil JSON</a>
                        <form action="{{ route('admin.backup.results.module.delete') }}" method="POST"
                            onsubmit="return confirm('Hapus modul JSON ini dari arsip server?');">
                            @csrf @method('DELETE')
                            <input type="hidden" name="archive" value="{{ $selectedArchive }}">
                            <input type="hidden" name="module" value="{{ $selectedModule }}">
                            <button type="submit" class="rounded-lg border border-red-300 px-3 py-1.5 text-xs font-bold text-red-600">Hapus JSON</button>
                        </form>
                        @endif
                    </div>
                    @endif
                </div>

                @if($json)
                <div class="space-y-6 p-5">
                    @forelse($friendlySections as $section)
                    <div>
                        <h3 class="mb-3 text-sm font-black text-slate-800 dark:text-white">{{ $section['title'] }}</h3>
                        @if(count($section['rows']))
                        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                            <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-700">
                                <thead class="bg-slate-50 dark:bg-slate-700/50">
                                    <tr>
                                        @foreach($section['columns'] as $column)
                                        <th class="px-3 py-2 text-left text-xs font-bold uppercase text-slate-500">{{ $column }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                                    @foreach($section['rows'] as $row)
                                    <tr>
                                        @foreach(array_keys($section['columns']) as $key)
                                        <td class="px-3 py-2 align-top text-slate-700 dark:text-slate-200">{{ is_array($row[$key] ?? null) ? json_encode($row[$key], JSON_UNESCAPED_UNICODE) : ($row[$key] ?? '-') }}</td>
                                        @endforeach
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @else
                        <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-500 dark:bg-slate-700 dark:text-slate-300">Tidak ada data.</p>
                        @endif
                    </div>
                    @empty
                    <p class="text-sm text-slate-500">Format JSON tidak dikenali untuk ditampilkan sebagai tabel.</p>
                    @endforelse
                </div>
                @endif
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
