@php
// Isi bila sudah ada. Jika kosong, teks/tautan pengganti yang tampil.
$kontakEmail = null;

$ikon = [
'logo' => 'M4 20V10m5 10V4m6 16v-7m5 7V8',
'rkas' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 3h6v4H9zM9 13l2 2 4-4',
'monitor' => 'M3 3v18h18M7 15l4-4 3 3 6-7',
'rekanan' => 'M16 20v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 10a4 4 0 100-8 4 4 0 000 8zm13 10v-2a4 4 0 00-3-3.9M16 2.1a4 4 0
010 7.8',
'laporan' => 'M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zm0 0v6h6M8 13h8M8 17h5',
'aman' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zm-3 9l2 2 4-4',
];

$nav = ['#beranda' => 'Beranda', '#fitur' => 'Fitur', '#mulai' => 'Mulai', '#kontak' => 'Kontak'];

$btn = 'inline-flex items-center justify-center rounded-lg px-4 sm:px-6 lg:px-8 py-3 text-sm font-semibold transition
focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-500';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth motion-reduce:scroll-auto">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'SI-KEUANGAN') }} | Sistem Informasi Keuangan Instansi</title>
    <meta name="description"
        content="Kelola perencanaan, realisasi, dan pelaporan keuangan sekolah dalam satu platform digital.">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
    <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>

<body class="bg-white text-slate-600 antialiased">

    <header class="sticky top-0 z-50 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl xl:max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="#beranda" class="flex items-center gap-2.5 font-extrabold tracking-tight text-[#0B1F3A]">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-[#0B1F3A] text-teal-300">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                        stroke-linecap="round" aria-hidden="true">
                        <path d="{{ $ikon['logo'] }}" />
                    </svg>
                </span>
                SI-KEUANGAN
            </a>

            <nav class="hidden items-center gap-8 text-sm font-medium md:flex" aria-label="Navigasi utama">
                @foreach ($nav as $href => $label)
                <a href="{{ $href }}" class="hover:text-blue-700">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="hidden items-center gap-2 md:flex">
                @auth
                <a href="{{ url('/dashboard') }}"
                    class="{{ $btn }} !py-2 bg-blue-700 text-white hover:bg-blue-800">Dashboard</a>
                @else
                <a href="{{ route('login') }}" class="{{ $btn }} !py-2 text-[#0B1F3A] hover:bg-slate-100">Login</a>
                @if (Route::has('register'))
                <a href="{{ route('register') }}"
                    class="{{ $btn }} !py-2 bg-blue-700 text-white hover:bg-blue-800">Daftar Instansi</a>
                @endif
                @endauth
            </div>

            <button id="menu-btn" type="button" class="rounded-lg p-2 text-[#0B1F3A] md:hidden" aria-label="Buka menu"
                aria-controls="menu" aria-expanded="false">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" />
                </svg>
            </button>
        </div>

        <div id="menu"
            class="hidden max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-slate-200 bg-white px-4 sm:px-6 lg:px-8 py-4 md:hidden">
            @foreach ($nav as $href => $label)
            <a href="{{ $href }}" class="block py-2.5 text-sm font-medium">{{ $label }}</a>
            @endforeach
            <div class="mt-3 grid gap-2">
                @auth
                <a href="{{ url('/dashboard') }}" class="{{ $btn }} bg-blue-700 text-white">Dashboard</a>
                @else
                <a href="{{ route('login') }}" class="{{ $btn }} border border-slate-300 text-[#0B1F3A]">Login</a>
                @if (Route::has('register'))
                <a href="{{ route('register') }}" class="{{ $btn }} bg-blue-700 text-white">Daftar Instansi</a>
                @endif
                @endauth
            </div>
        </div>
    </header>

    <main>
        <section id="beranda" class="scroll-mt-16 overflow-hidden bg-[#08172E] text-slate-300"
            style="background-image:linear-gradient(rgba(255,255,255,.04) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.04) 1px,transparent 1px);background-size:48px 48px">
            <div class="mx-auto max-w-4xl px-4 pt-14 text-center sm:px-6 sm:pt-24">
                <h1 class="text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">
                    Transformasi Digital Pengelolaan Keuangan Sekolah</h1>
                <p class="mx-auto mt-6 max-w-2xl text-base leading-7 sm:text-lg sm:leading-8">Kelola perencanaan,
                    realisasi, dan pelaporan keuangan sekolah secara terintegrasi, transparan, dan akuntabel dalam satu
                    platform digital.</p>
                <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                    <a href="{{ auth()->check() ? url('/dashboard') : route('login') }}"
                        class="{{ $btn }} bg-teal-400 text-[#08172E] hover:bg-teal-300">Akses Portal Utama</a>
                    <a href="#fitur" class="{{ $btn }} border border-white/25 text-white hover:bg-white/10">Pelajari
                        Sistem</a>
                </div>
            </div>

            <figure class="mx-auto mt-12 max-w-5xl px-4 sm:mt-16 sm:px-6">
                <div class="flex overflow-hidden rounded-t-2xl border border-b-0 border-white/20 bg-slate-100 text-xs text-slate-600 shadow-2xl shadow-black/50"
                    aria-hidden="true">
                    <div class="hidden w-48 shrink-0 border-r border-slate-200 bg-white p-4 md:block">
                        <p class="mb-5 font-extrabold text-[#0B1F3A]">SI-KEUANGAN</p>
                        @foreach (['Ringkasan', 'E-RKAS', 'Realisasi', 'Rekanan', 'Laporan'] as $menuItem)
                        <p
                            class="mb-1 rounded-md px-3 py-2 {{ $loop->first ? 'bg-blue-50 font-semibold text-blue-700' : '' }}">
                            {{ $menuItem }}</p>
                        @endforeach
                    </div>
                    <div class="min-w-0 flex-1 p-3 sm:p-5">
                        <div class="flex justify-between gap-2"><b class="text-sm text-[#0B1F3A]">Ringkasan
                                anggaran</b><span>Contoh tampilan</span></div>
                        <div class="mt-4 grid grid-cols-1 gap-3 min-[420px]:grid-cols-3">
                            @foreach (['Anggaran terealisasi' => '62%', 'Transaksi tercatat' => '24', 'Sudah
                            diverifikasi' => '19'] as $label => $nilai)
                            <div class="rounded-lg border border-slate-200 bg-white p-3">
                                <p>{{ $label }}</p>
                                <p class="mt-1 text-xl font-extrabold text-[#0B1F3A]">{{ $nilai }}</p>
                            </div>
                            @endforeach
                        </div>
                        <div class="mt-3 grid gap-3 lg:grid-cols-3">
                            <div class="rounded-lg border border-slate-200 bg-white p-4 lg:col-span-2">
                                <p class="font-semibold text-[#0B1F3A]">Grafik realisasi anggaran</p>
                                <div class="mt-4 flex h-32 items-end gap-1.5 sm:gap-3">
                                    @foreach ([30, 46, 40, 62, 54, 76, 68, 90] as $tinggi)
                                    <div class="flex-1 rounded-t {{ $loop->last ? 'bg-teal-500' : 'bg-blue-700' }}"
                                        style="height:{{ $tinggi }}%"></div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-white p-4">
                                <p class="font-semibold text-[#0B1F3A]">Laporan keuangan</p>
                                @foreach (['Triwulan I' => 'Selesai', 'Triwulan II' => 'Draf', 'Triwulan III' =>
                                'Belum', 'Triwulan IV' => 'Belum'] as $periode => $status)
                                <p class="flex justify-between border-b border-slate-100 py-2">{{ $periode }} <b>{{
                                        $status }}</b></p>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                <figcaption class="sr-only">Ilustrasi dashboard. Angka bukan data aktual.</figcaption>
            </figure>
        </section>

        <section class="border-b border-slate-200 bg-white" aria-label="Keunggulan sistem">
            <ul
                class="mx-auto grid max-w-6xl grid-cols-2 gap-5 px-4 py-7 text-xs font-semibold text-[#0B1F3A] sm:px-6 sm:text-sm lg:grid-cols-4">
                @foreach (['logo' => 'Sistem Terintegrasi', 'aman' => 'Keamanan Data', 'monitor' => 'Monitoring
                Anggaran', 'laporan' => 'Pelaporan Digital'] as $key => $label)
                <li class="flex items-center gap-3 lg:justify-center">
                    <svg class="h-5 w-5 shrink-0 text-teal-600" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="{{ $ikon[$key] }}" />
                    </svg>
                    {{ $label }}
                </li>
                @endforeach
            </ul>
        </section>

        <section id="fitur" class="scroll-mt-16 bg-slate-50">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24">
                <h2 class="max-w-xl text-2xl font-extrabold tracking-tight text-[#0B1F3A] sm:text-4xl">Satu alur kerja,
                    dari rencana sampai laporan</h2>
                <div
                    class="mt-10 divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    @foreach ([
                    ['rkas', 'E-RKAS', 'Digitalisasi perencanaan dan pengelolaan kegiatan anggaran.'],
                    ['monitor', 'Monitoring Anggaran', 'Pantau realisasi dan penggunaan anggaran secara terstruktur.'],
                    ['rekanan', 'Database Rekanan', 'Pengelolaan data pihak ketiga secara terpusat.'],
                    ['laporan', 'Laporan Keuangan', 'Mempermudah administrasi dan pelaporan keuangan instansi.'],
                    ] as [$key, $judul, $teks])
                    <article
                        class="group grid gap-4 p-5 transition hover:bg-blue-50/50 sm:p-8 md:grid-cols-[3.5rem_1fr_1.4fr] md:items-center">
                        <span class="grid h-14 w-14 place-items-center rounded-xl bg-[#0B1F3A] text-teal-300">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="{{ $ikon[$key] }}" />
                            </svg>
                        </span>
                        <h3 class="text-lg font-bold text-[#0B1F3A] sm:text-xl">{{ $judul }}</h3>
                        <p class="text-sm leading-6 sm:text-base sm:leading-7">{{ $teks }}</p>
                    </article>
                    @endforeach
                </div>
            </div>
        </section>


        <section id="mulai" class="scroll-mt-16 bg-[#0B1F3A]">
            <div
                class="mx-auto flex max-w-6xl xl:max-w-7xl flex-col gap-8 px-4 sm:px-6 lg:px-8 py-16 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl text-white">Mulai kelola keuangan
                        sekolah secara digital</h2>
                    <p class="mt-3 max-w-xl leading-7 text-slate-300">Masuk ke portal untuk menyusun rencana, memantau
                        realisasi, dan menyiapkan laporan.</p>
                </div>
                <div class="flex shrink-0 flex-col gap-3 sm:flex-row">
                    @auth
                    <a href="{{ url('/dashboard') }}" class="{{ $btn }} bg-white text-[#0B1F3A] hover:bg-slate-100">Buka
                        Dashboard</a>
                    @else
                    <a href="{{ route('login') }}"
                        class="{{ $btn }} bg-white text-[#0B1F3A] hover:bg-slate-100">Login</a>
                    @if (Route::has('register'))
                    <a href="{{ route('register') }}"
                        class="{{ $btn }} border border-white/30 text-white hover:bg-white/10">Daftar Instansi</a>
                    @endif
                    @endauth
                </div>
            </div>
        </section>
    </main>

    <footer id="kontak" class="scroll-mt-16">
        <div
            class="mx-auto grid max-w-6xl xl:max-w-7xl gap-10 px-4 sm:px-6 lg:px-8 py-12 text-sm sm:grid-cols-2 md:grid-cols-3">
            <div>
                <p class="font-extrabold text-[#0B1F3A]">SI-KEUANGAN</p>
                <p class="mt-3 max-w-xs leading-6">Sistem Informasi Keuangan Instansi untuk perencanaan, realisasi, dan
                    pelaporan keuangan sekolah.</p>
            </div>
            <nav aria-label="Navigasi bawah">
                <p class="font-bold text-[#0B1F3A]">Navigasi</p>
                @foreach ($nav as $href => $label)
                <a href="{{ $href }}" class="mt-2 block hover:text-blue-700">{{ $label }}</a>
                @endforeach
            </nav>
            <div>
                <p class="font-bold text-[#0B1F3A]">Kontak</p>
                @if ($kontakEmail)
                <a href="mailto:{{ $kontakEmail }}" class="mt-2 block break-all hover:text-blue-700">{{ $kontakEmail
                    }}</a>
                @else
                <p class="mt-2 leading-6">Hubungi administrator sistem di instansi Anda.</p>
                @endif

                @if (Route::has('privacy'))
                <a href="{{ route('privacy') }}" class="mt-4 block hover:text-blue-700">Kebijakan Privasi</a>
                @else
                <details class="mt-4">
                    <summary class="cursor-pointer hover:text-blue-700">Kebijakan Privasi</summary>
                    <p class="mt-2 leading-6">Dokumen kebijakan privasi belum dipublikasikan. Tanyakan kepada
                        administrator sistem.</p>
                </details>
                @endif
            </div>
        </div>
        <p class="border-t border-slate-200 px-4 sm:px-6 lg:px-8 py-5 text-center text-xs">&copy; {{ date('Y') }}
            SI-KEUANGAN. Hak cipta dilindungi.</p>
    </footer>

    <script>
        (function () {
            const btn = document.getElementById('menu-btn');
            const menu = document.getElementById('menu');
            const atur = (buka) => {
                menu.classList.toggle('hidden', !buka);
                btn.setAttribute('aria-expanded', buka);
                btn.setAttribute('aria-label', buka ? 'Tutup menu' : 'Buka menu');
            };
            btn.addEventListener('click', () => atur(menu.classList.contains('hidden')));
            window.matchMedia('(min-width: 768px)').addEventListener('change', (e) => e.matches && atur(false));
            menu.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => atur(false)));
        })();
    </script>
</body>

</html>