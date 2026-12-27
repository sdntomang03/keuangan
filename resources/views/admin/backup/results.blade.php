<x-app-layout>
    <div class="mx-auto max-w-screen-2xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-2xl font-black uppercase tracking-tight text-slate-800 dark:text-white">Hasil Backup JSON</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Pilih arsip backup modul untuk melihat isi JSON Belanja, Ekskul, atau Persuratan.
            </p>
        </div>

        <div class="grid gap-6 lg:grid-cols-[320px_minmax(0,1fr)]">
            <aside class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                <h2 class="mb-3 text-sm font-black uppercase tracking-wider text-slate-500">Arsip Modul</h2>
                @forelse($archives as $archive)
                <a href="{{ route('admin.backup.results', ['archive' => $archive->getFilename(), 'module' => $selectedArchive === $archive->getFilename() ? $selectedModule : null]) }}"
                    class="mb-2 block rounded-xl border px-3 py-3 text-sm {{ $selectedArchive === $archive->getFilename() ? 'border-indigo-300 bg-indigo-50 font-bold text-indigo-700 dark:border-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-300' : 'border-slate-200 text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700' }}">
                    <span class="block break-all">{{ $archive->getFilename() }}</span>
                    <span class="mt-1 block text-xs font-normal text-slate-500 dark:text-slate-400">
                        {{ \Carbon\Carbon::createFromTimestamp($archive->getMTime())->locale('id')->translatedFormat('d M Y H:i') }}
                    </span>
                </a>
                @empty
                <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500 dark:bg-slate-700 dark:text-slate-300">
                    Belum ada arsip backup modul. Buat backup pada halaman Backup Data.
                </p>
                @endforelse
            </aside>

            <section class="min-w-0 rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
                @if($selectedArchive === '')
                <div class="p-8 text-center text-sm text-slate-500">Belum ada arsip yang dipilih.</div>
                @else
                <div class="border-b border-slate-200 p-5 dark:border-slate-700">
                    <p class="break-all text-sm font-bold text-slate-800 dark:text-white">{{ $selectedArchive }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach($availableModules as $module)
                        <a href="{{ route('admin.backup.results', ['archive' => $selectedArchive, 'module' => $module]) }}"
                            class="rounded-lg px-3 py-1.5 text-xs font-bold {{ $selectedModule === $module ? 'bg-indigo-600 text-white' : 'border border-slate-300 text-slate-600 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                            {{ ucfirst($module) }}
                        </a>
                        @endforeach
                    </div>
                </div>

                @if($json)
                <div class="p-5">
                    <div class="mb-3 grid gap-2 text-xs text-slate-500 sm:grid-cols-4 dark:text-slate-400">
                        <div><span class="font-bold">Module:</span> {{ $json['module'] ?? '-' }}</div>
                        <div><span class="font-bold">Tahun:</span> {{ $json['tahun'] ?? '-' }}</div>
                        <div><span class="font-bold">Periode:</span> {{ $json['periode'] ?? '-' }}</div>
                        <div><span class="font-bold">Dibuat:</span> {{ $json['generated_at'] ?? '-' }}</div>
                    </div>
                    <pre class="max-h-[70vh] overflow-auto rounded-xl bg-slate-950 p-4 text-xs leading-5 text-emerald-300">{{ json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
                @else
                <div class="p-8 text-center text-sm text-slate-500">Data JSON modul tidak dapat dibaca.</div>
                @endif
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
