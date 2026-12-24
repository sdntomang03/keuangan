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
        <section id="beranda" class="scroll-mt-16 overflow-hidden bg-gradient-to-b from-slate-50 to-white">
            <div
                class="mx-auto grid max-w-6xl xl:max-w-7xl items-center gap-12 px-4 sm:px-6 lg:px-8 py-16 lg:grid-cols-2 lg:py-24 xl:gap-20">
                <div class="min-w-0 text-center lg:text-left">
                    <h1
                        class="text-3xl min-[400px]:text-4xl font-extrabold leading-tight tracking-tight text-[#0B1F3A] sm:text-5xl xl:text-6xl">
                        Transformasi Digital Pengelolaan Keuangan Sekolah</h1>
                    <p class="mx-auto mt-5 max-w-xl lg:mx-0 text-base leading-7 sm:text-lg sm:leading-8">Kelola
                        perencanaan, realisasi, dan pelaporan keuangan sekolah secara terintegrasi, transparan, dan
                        akuntabel dalam satu platform digital.</p>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-center lg:justify-start">
                        @auth
                        <a href="{{ url('/dashboard') }}"
                            class="{{ $btn }} bg-blue-700 text-white hover:bg-blue-800">Akses Portal Utama</a>
                        @else
                        <a href="{{ route('login') }}" class="{{ $btn }} bg-blue-700 text-white hover:bg-blue-800">Akses
                            Portal Utama</a>
                        @endauth
                        <a href="#fitur"
                            class="{{ $btn }} border border-slate-300 bg-white text-[#0B1F3A] hover:border-slate-400">Pelajari
                            Sistem</a>
                    </div>
                </div>

                <figure class="mx-auto w-full min-w-0 max-w-xl lg:max-w-none">
                    <div class="rounded-2xl bg-[#0B1F3A] p-3 shadow-2xl shadow-blue-900/20 sm:p-4" aria-hidden="true">
                        <div class="flex items-center justify-between px-1 pb-3 text-xs text-slate-300">
                            <span class="font-semibold text-white">Ringkasan anggaran</span>
                            <span>Contoh tampilan</span>
                        </div>
                        <div class="rounded-xl bg-white p-4 sm:p-5">
                            <div class="flex flex-col items-center gap-4 min-[400px]:flex-row">
                                <div class="grid h-24 w-24 shrink-0 place-items-center rounded-full"
                                    style="background: conic-gradient(#0d9488 0 62%, #e2e8f0 0)">
                                    <div
                                        class="grid h-16 w-16 place-items-center rounded-full bg-white text-lg font-extrabold text-[#0B1F3A]">
                                        62%</div>
                                </div>
                                <dl class="w-full min-w-0 flex-1 space-y-2 text-xs">
                                    @foreach (['Direncanakan' => 'bg-blue-700', 'Terealisasi' => 'bg-teal-600', 'Sisa
                                    anggaran' => 'bg-slate-300'] as $label => $warna)
                                    <div class="flex items-center gap-2">
                                        <dt class="flex flex-1 items-center gap-2"><span
                                                class="h-2 w-2 rounded-full {{ $warna }}"></span>{{ $label }}</dt>
                                        <dd class="h-2 w-12 rounded bg-slate-200"></dd>
                                    </div>
                                    @endforeach
                                </dl>
                            </div>

                            <p class="mt-5 text-xs font-semibold text-[#0B1F3A]">Grafik realisasi per bulan</p>
                            <div class="mt-3 flex h-24 items-end gap-2 border-b border-slate-200">
                                @foreach ([35, 48, 42, 64, 55, 78, 70, 88] as $tinggi)
                                <div class="flex-1 rounded-t {{ $loop->last ? 'bg-teal-600' : 'bg-blue-700/80' }}"
                                    style="height: {{ $tinggi }}%"></div>
                                @endforeach
                            </div>

                            <div class="mt-4 grid grid-cols-1 gap-3 text-xs min-[400px]:grid-cols-2">
                                <div class="rounded-lg bg-slate-50 p-3">
                                    <p class="font-semibold text-[#0B1F3A]">Statistik transaksi</p>
                                    <p class="mt-2 flex justify-between">Tercatat <b>24</b></p>
                                    <p class="flex justify-between">Diverifikasi <b>19</b></p>
                                </div>
                                <div class="rounded-lg bg-slate-50 p-3">
                                    <p class="font-semibold text-[#0B1F3A]">Laporan keuangan</p>
                                    <p class="mt-2 flex justify-between">Triwulan I <b class="text-teal-700">Selesai</b>
                                    </p>
                                    <p class="flex justify-between">Triwulan II <b class="text-blue-700">Draf</b></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <figcaption class="mt-3 text-center text-xs text-slate-500">Ilustrasi antarmuka. Seluruh angka bukan
                        data aktual.</figcaption>
                </figure>
            </div>
        </section>

        <section class="border-y border-slate-200" aria-label="Keunggulan sistem">
            <ul
                class="mx-auto grid max-w-6xl xl:max-w-7xl grid-cols-2 gap-x-3 gap-y-5 px-4 sm:px-6 lg:px-8 py-7 text-xs font-semibold text-[#0B1F3A] sm:text-sm lg:grid-cols-4">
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

        <section id="fitur" class="mx-auto max-w-6xl xl:max-w-7xl scroll-mt-16 px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            <h2 class="max-w-xl text-2xl font-extrabold tracking-tight sm:text-3xl text-[#0B1F3A]">Dari rencana anggaran
                sampai laporan</h2>
            <p class="mt-3 max-w-xl leading-7">Empat modul yang mendukung pekerjaan kepala sekolah, bendahara, dan
                operator.</p>
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-12">
                @foreach ([
                ['rkas', 'E-RKAS', 'Digitalisasi perencanaan dan pengelolaan kegiatan anggaran.', 'lg:col-span-7'],
                ['monitor', 'Monitoring Anggaran', 'Pantau realisasi dan penggunaan anggaran secara terstruktur.',
                'lg:col-span-5'],
                ['rekanan', 'Database Rekanan', 'Pengelolaan data pihak ketiga secara terpusat.', 'lg:col-span-5'],
                ['laporan', 'Laporan Keuangan', 'Mempermudah administrasi dan pelaporan keuangan instansi.',
                'lg:col-span-7'],
                ] as [$key, $judul, $teks, $lebar])
                <article
                    class="{{ $lebar }} rounded-xl border border-slate-200 bg-slate-50 p-5 sm:p-7 transition hover:border-blue-300 hover:bg-white">
                    <svg class="h-7 w-7 text-blue-700" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="{{ $ikon[$key] }}" />
                    </svg>
                    <h3 class="mt-8 text-lg font-bold text-[#0B1F3A]">{{ $judul }}</h3>
                    <p class="mt-2 max-w-md text-sm leading-6">{{ $teks }}</p>
                </article>
                @endforeach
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