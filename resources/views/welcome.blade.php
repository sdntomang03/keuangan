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

$nav = [
    '#beranda' => 'Beranda',
    '#fitur' => 'Fitur',
    '/dokumentasi' => 'Dokumentasi',
    '#mulai' => 'Mulai',
    '#kontak' => 'Kontak',
];

$btn = 'inline-flex items-center justify-center rounded-xl px-4 sm:px-5 lg:px-6 py-3 text-sm font-semibold transition
duration-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2
focus-visible:outline-teal-500';

// Padding horizontal global agar konsisten di semua section
$pad = 'px-4 sm:px-6 lg:px-8 xl:px-12 2xl:px-16';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth motion-reduce:scroll-auto">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'SI-KEUANGAN') }} | Sistem Informasi Keuangan Instansi</title>
    <meta name="description"
        content="Kelola perencanaan, realisasi, dan pelaporan keuangan sekolah dalam satu platform digital yang terintegrasi, transparan, dan akuntabel.">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|inter:400,500,600,700"
        rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
    <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
        }

        .bg-grid {
            background-image:
                linear-gradient(to right, rgba(15, 23, 42, 0.04) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(15, 23, 42, 0.04) 1px, transparent 1px);
            background-size: 40px 40px;
        }

        .gradient-hero {
            background:
                radial-gradient(ellipse 60% 50% at 50% 0%, rgba(29, 78, 216, 0.08), transparent 70%),
                radial-gradient(ellipse 40% 40% at 80% 30%, rgba(13, 148, 136, 0.07), transparent 70%);
        }

        /* Navbar link underline animation */
        .nav-link {
            position: relative;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: -6px;
            height: 2px;
            border-radius: 9999px;
            background: linear-gradient(90deg, #1d4ed8, #0d9488);
            transform: scaleX(0);
            transform-origin: center;
            transition: transform 0.25s ease;
        }

        .nav-link:hover::after,
        .nav-link:focus-visible::after {
            transform: scaleX(1);
        }

        @keyframes welcome-fade-up {
            from {
                opacity: 0;
                transform: translateY(18px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes welcome-float {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-8px);
            }
        }

        @keyframes welcome-bar {
            from {
                transform: scaleY(0);
                transform-origin: bottom;
            }
            to {
                transform: scaleY(1);
                transform-origin: bottom;
            }
        }

        @keyframes welcome-pulse {
            0%, 100% {
                opacity: 1;
                box-shadow: 0 0 0 0 rgba(20, 184, 166, 0);
            }
            50% {
                opacity: 0.72;
                box-shadow: 0 0 0 5px rgba(20, 184, 166, 0.12);
            }
        }

        @keyframes welcome-breathe {
            0%, 100% {
                transform: translateY(0) scale(1);
            }
            50% {
                transform: translateY(-4px) scale(1.025);
            }
        }

        @keyframes welcome-glow-drift {
            0%, 100% {
                transform: translate3d(0, 0, 0) scale(1);
            }
            50% {
                transform: translate3d(-18px, 12px, 0) scale(1.08);
            }
        }

        @keyframes welcome-orbit-one {
            from {
                transform: translate(-50%, -50%) rotate(-12deg);
            }
            to {
                transform: translate(-50%, -50%) rotate(348deg);
            }
        }

        @keyframes welcome-orbit-two {
            from {
                transform: translate(-50%, -50%) rotate(24deg);
            }
            to {
                transform: translate(-50%, -50%) rotate(-336deg);
            }
        }

        @keyframes welcome-orbit-three {
            from {
                transform: translate(-50%, -50%) rotate(8deg);
            }
            to {
                transform: translate(-50%, -50%) rotate(368deg);
            }
        }

        .welcome-orbit-system {
            position: absolute;
            z-index: 0;
            left: 50%;
            top: 50%;
            width: min(112%, 760px);
            height: 220px;
            transform: translate(-50%, -50%);
            pointer-events: none;
            opacity: 0.72;
        }

        .welcome-orbit {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            border: 1px solid rgba(29, 78, 216, 0.12);
            border-radius: 9999px;
        }

        .welcome-orbit-one {
            width: 92%;
            height: 82%;
            animation: welcome-orbit-one 18s linear infinite;
        }

        .welcome-orbit-two {
            width: 72%;
            height: 118%;
            border-color: rgba(13, 148, 136, 0.14);
            animation: welcome-orbit-two 24s linear infinite;
        }

        .welcome-orbit-three {
            width: 112%;
            height: 48%;
            border-color: rgba(100, 116, 139, 0.10);
            animation: welcome-orbit-three 30s linear infinite;
        }

        .welcome-orbit::before {
            content: '';
            position: absolute;
            left: -4px;
            top: 50%;
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background: #1d4ed8;
            box-shadow: 0 0 14px rgba(29, 78, 216, 0.38);
            transform: translateY(-50%);
        }

        .welcome-orbit-two::before {
            width: 7px;
            height: 7px;
            background: #0d9488;
            box-shadow: 0 0 12px rgba(13, 148, 136, 0.42);
        }

        .welcome-orbit-three::before {
            width: 5px;
            height: 5px;
            background: #64748b;
            box-shadow: 0 0 10px rgba(100, 116, 139, 0.28);
        }

        .welcome-reveal {
            opacity: 0;
            transform: translateY(18px);
        }

        .welcome-reveal.is-visible {
            animation: welcome-fade-up 0.7s ease-out both;
        }

        [data-welcome-mockup].is-visible {
            animation: welcome-fade-up 0.85s 0.12s ease-out both,
                welcome-float 5s 1s ease-in-out infinite;
        }

        [data-welcome-bars].is-visible [data-welcome-bar] {
            animation: welcome-bar 0.55s ease-out both;
            animation-delay: calc(var(--welcome-bar-index, 0) * 70ms);
        }

        .welcome-status-dot {
            animation: welcome-pulse 2.8s ease-in-out infinite;
        }

        .welcome-trust-icon {
            animation: welcome-breathe 4.8s ease-in-out infinite;
            animation-delay: var(--welcome-delay, 0ms);
        }

        .welcome-feature-icon {
            animation: welcome-breathe 5.2s ease-in-out infinite;
            animation-delay: var(--welcome-delay, 0ms);
        }

        .welcome-glow-one {
            animation: welcome-glow-drift 8s ease-in-out infinite;
        }

        .welcome-glow-two {
            animation: welcome-glow-drift 10s 1.2s ease-in-out infinite reverse;
        }

        @media (prefers-reduced-motion: reduce) {
            .welcome-reveal,
            [data-welcome-mockup] {
                opacity: 1;
                transform: none;
            }

            .welcome-reveal.is-visible,
            [data-welcome-mockup].is-visible,
            [data-welcome-bars].is-visible [data-welcome-bar],
            .welcome-status-dot,
            .welcome-trust-icon,
            .welcome-feature-icon,
            .welcome-glow-one,
            .welcome-glow-two,
            .welcome-orbit-one,
            .welcome-orbit-two,
            .welcome-orbit-three {
                animation: none;
            }
        }
    </style>
</head>

<body class="bg-white text-slate-600 antialiased">

    {{-- ============ NAVIGATION ============ --}}
    <header
        class="sticky top-0 z-50 border-b border-slate-200/70 bg-white/80 backdrop-blur-xl supports-[backdrop-filter]:bg-white/70">
        <div class="flex h-16 w-full items-center justify-between gap-4 {{ $pad }} lg:h-[72px]">

            {{-- Logo --}}
            <a href="#beranda"
                class="group flex shrink-0 items-center gap-3 font-extrabold tracking-tight text-[#0B1F3A]">
                <span
                    class="relative grid h-10 w-10 place-items-center rounded-xl bg-[#0B1F3A] text-teal-300 shadow-sm shadow-blue-900/20 transition duration-200 group-hover:shadow-md group-hover:shadow-blue-900/25">
                    <span class="absolute inset-0 rounded-xl bg-gradient-to-br from-white/10 to-transparent"
                        aria-hidden="true"></span>
                    <svg class="relative h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                        <path d="{{ $ikon['logo'] }}" />
                    </svg>
                </span>
                <span class="flex flex-col leading-none">
                    <span class="text-[15px] font-extrabold tracking-tight lg:text-base">SI-KEUANGAN</span>
                    <span
                        class="mt-0.5 hidden text-[10px] font-medium uppercase tracking-[0.14em] text-slate-400 sm:block">
                        Sistem Informasi Keuangan
                    </span>
                </span>
            </a>

            {{-- Desktop nav (center) --}}
            <nav class="hidden flex-1 items-center justify-center md:flex" aria-label="Navigasi utama">
                <ul class="flex items-center gap-1 rounded-full border border-slate-200/80 bg-slate-50/70 p-1">
                    @foreach ($nav as $href => $label)
                    <li>
                        <a href="{{ $href }}"
                            class="nav-link inline-flex items-center rounded-full px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-white hover:text-[#0B1F3A] hover:shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-500">
                            {{ $label }}
                        </a>
                    </li>
                    @endforeach
                </ul>
            </nav>

            {{-- Desktop actions --}}
            <div class="hidden shrink-0 items-center gap-2 md:flex">
                @auth
                <a href="{{ url('/dashboard') }}"
                    class="group inline-flex items-center gap-2 rounded-xl bg-[#0B1F3A] px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-900/20 transition duration-200 hover:bg-blue-800 hover:shadow-md hover:shadow-blue-900/25 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-500">
                    Dashboard
                    <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" />
                    </svg>
                </a>
                @else
                <a href="{{ route('login') }}"
                    class="inline-flex items-center rounded-xl px-4 py-2.5 text-sm font-semibold text-[#0B1F3A] transition-colors hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-500">
                    Login
                </a>
                @if (Route::has('register'))
                <a href="{{ route('register') }}"
                    class="group inline-flex items-center gap-2 rounded-xl bg-[#0B1F3A] px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-900/20 transition duration-200 hover:bg-blue-800 hover:shadow-md hover:shadow-blue-900/25 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-500">
                    Daftar Instansi
                    <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" />
                    </svg>
                </a>
                @endif
                @endauth
            </div>

            {{-- Mobile menu button --}}
            <button id="menu-btn" type="button"
                class="grid h-10 w-10 place-items-center rounded-xl border border-slate-200 bg-white text-[#0B1F3A] shadow-sm transition hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-500 md:hidden"
                aria-label="Buka menu" aria-controls="menu" aria-expanded="false">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" />
                </svg>
            </button>
        </div>

        {{-- Mobile menu panel --}}
        <div id="menu"
            class="hidden max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-slate-200 bg-white {{ $pad }} py-4 md:hidden">
            <nav aria-label="Navigasi mobile">
                <ul class="space-y-1">
                    @foreach ($nav as $href => $label)
                    <li>
                        <a href="{{ $href }}"
                            class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-[#0B1F3A]">
                            {{ $label }}
                            <svg class="h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 6l6 6-6 6" />
                            </svg>
                        </a>
                    </li>
                    @endforeach
                </ul>
            </nav>
            <div class="mt-4 grid gap-2 border-t border-slate-200 pt-4">
                @auth
                <a href="{{ url('/dashboard') }}"
                    class="{{ $btn }} bg-[#0B1F3A] text-white shadow-sm shadow-blue-900/20">Dashboard</a>
                @else
                <a href="{{ route('login') }}"
                    class="{{ $btn }} border border-slate-300 bg-white text-[#0B1F3A]">Login</a>
                @if (Route::has('register'))
                <a href="{{ route('register') }}"
                    class="{{ $btn }} bg-[#0B1F3A] text-white shadow-sm shadow-blue-900/20">Daftar Instansi</a>
                @endif
                @endauth
            </div>
        </div>
    </header>

    <main>
        {{-- ============ HERO SECTION ============ --}}
        <section id="beranda" class="relative scroll-mt-16 overflow-hidden gradient-hero">
            <div class="absolute inset-0 bg-grid opacity-40" aria-hidden="true"></div>
            <div
                class="relative grid w-full items-center gap-14 {{ $pad }} py-16 sm:py-20 lg:grid-cols-2 lg:py-24 xl:gap-20 xl:py-28">
                <div class="welcome-reveal min-w-0 text-center lg:text-left" data-welcome-reveal>
                    <div
                        class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-600 shadow-sm">
                        <span class="welcome-status-dot h-1.5 w-1.5 rounded-full bg-teal-500"></span>
                        Platform Keuangan Instansi Pendidikan
                    </div>

                    <div class="relative isolate">
                        <div class="welcome-orbit-system" aria-hidden="true">
                            <div class="welcome-orbit welcome-orbit-one"></div>
                            <div class="welcome-orbit welcome-orbit-two"></div>
                            <div class="welcome-orbit welcome-orbit-three"></div>
                        </div>
                        <h1
                            class="relative z-10 mt-5 text-3xl min-[400px]:text-4xl font-extrabold leading-tight tracking-tight text-[#0B1F3A] sm:text-5xl lg:text-6xl xl:text-7xl">
                            Transformasi Digital Pengelolaan Keuangan Sekolah
                        </h1>
                    </div>

                    <p
                        class="mx-auto mt-6 max-w-xl lg:mx-0 text-base leading-7 text-slate-600 sm:text-lg sm:leading-8 xl:max-w-2xl xl:text-xl xl:leading-9">
                        Kelola perencanaan, realisasi, dan pelaporan keuangan sekolah secara terintegrasi, transparan,
                        dan akuntabel dalam satu platform digital.
                    </p>

                    <div class="mt-9 flex flex-col gap-3 sm:flex-row sm:justify-center lg:justify-start">
                        @auth
                        <a href="{{ url('/dashboard') }}"
                            class="{{ $btn }} bg-[#0B1F3A] text-white shadow-lg shadow-blue-900/20 hover:bg-blue-800">
                            Akses Portal Utama
                            <svg class="ml-1.5 h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14M13 6l6 6-6 6" />
                            </svg>
                        </a>
                        @else
                        <a href="{{ route('login') }}"
                            class="{{ $btn }} bg-[#0B1F3A] text-white shadow-lg shadow-blue-900/20 hover:bg-blue-800">
                            Akses Portal Utama
                            <svg class="ml-1.5 h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14M13 6l6 6-6 6" />
                            </svg>
                        </a>
                        @endauth
                        <a href="#fitur"
                            class="{{ $btn }} border border-slate-300 bg-white text-[#0B1F3A] hover:border-slate-400 hover:bg-slate-50">
                            Pelajari Sistem
                        </a>
                    </div>

                    <p class="mt-6 text-xs text-slate-500">Dirancang untuk kepala sekolah, bendahara, operator, dan
                        pengelola administrasi keuangan.</p>
                </div>

                {{-- Dashboard Mockup --}}
                <figure class="relative mx-auto w-full min-w-0 max-w-xl lg:max-w-none" data-welcome-mockup>
                    <div class="absolute -inset-4 rounded-3xl bg-gradient-to-br from-blue-600/10 via-teal-500/10 to-transparent blur-2xl"
                        aria-hidden="true"></div>
                    <div class="relative rounded-2xl border border-slate-200 bg-white p-2 shadow-2xl shadow-blue-900/10 sm:p-3"
                        aria-hidden="true">
                        <div class="flex items-center gap-2 px-3 pb-2 pt-1">
                            <span class="h-2.5 w-2.5 rounded-full bg-slate-200"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-slate-200"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-slate-200"></span>
                            <span
                                class="ml-2 flex-1 truncate rounded-md bg-slate-100 px-2 py-0.5 text-[10px] text-slate-500">https://keuangan.sdntomang03.sch.id/</span>
                        </div>

                        <div class="flex items-center justify-between rounded-t-xl bg-[#0B1F3A] px-4 py-3 text-white">
                            <div class="flex items-center gap-2">
                                <span class="grid h-6 w-6 place-items-center rounded-md bg-white/10 text-teal-300">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2.5" stroke-linecap="round">
                                        <path d="{{ $ikon['logo'] }}" />
                                    </svg>
                                </span>
                                <span class="text-xs font-semibold">Ringkasan Anggaran</span>
                            </div>
                            <span
                                class="rounded-md bg-white/10 px-2 py-0.5 text-[10px] text-slate-300">Si-Keuangan</span>
                        </div>

                        <div class="rounded-b-xl bg-white p-4 sm:p-5 xl:p-6">
                            <div class="flex flex-col items-center gap-4 min-[400px]:flex-row">
                                <div class="relative grid h-24 w-24 shrink-0 place-items-center rounded-full xl:h-28 xl:w-28"
                                    style="background: conic-gradient(#1d4ed8 0 38%, #0d9488 38% 62%, #e2e8f0 62% 100%)">
                                    <div
                                        class="grid h-16 w-16 place-items-center rounded-full bg-white text-lg font-extrabold text-[#0B1F3A] xl:h-20 xl:w-20 xl:text-xl">
                                        62%</div>
                                </div>
                                <dl class="w-full min-w-0 flex-1 space-y-2.5 text-xs xl:text-sm">
                                    @foreach (['Direncanakan' => 'bg-blue-700', 'Terealisasi' => 'bg-teal-600', 'Sisa
                                    anggaran' => 'bg-slate-300'] as $label => $warna)
                                    <div class="flex items-center gap-2">
                                        <dt class="flex flex-1 items-center gap-2 text-slate-600">
                                            <span class="h-2 w-2 rounded-full {{ $warna }}"></span>{{ $label }}
                                        </dt>
                                        <dd class="h-2 w-12 rounded bg-slate-200 xl:w-16"></dd>
                                    </div>
                                    @endforeach
                                </dl>
                            </div>

                            <p class="mt-6 text-xs font-semibold text-[#0B1F3A] xl:text-sm">Grafik realisasi per bulan
                            </p>
                            <div class="mt-3 flex h-24 items-end gap-2 border-b border-slate-200 xl:h-32"
                                data-welcome-bars>
                                @foreach ([35, 48, 42, 64, 55, 78, 70, 88] as $tinggi)
                                <div class="flex-1 rounded-t {{ $loop->last ? 'bg-teal-600' : 'bg-blue-700/80' }}"
                                    data-welcome-bar
                                    style="height: {{ $tinggi }}%; --welcome-bar-index: {{ $loop->index }}"></div>
                                @endforeach
                            </div>

                            <div class="mt-4 grid grid-cols-1 gap-3 text-xs min-[400px]:grid-cols-2 xl:text-sm">
                                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 xl:p-4">
                                    <p class="font-semibold text-[#0B1F3A]">Statistik transaksi</p>
                                    <p class="mt-2 flex justify-between text-slate-600">Tercatat <b
                                            class="text-[#0B1F3A]">24</b></p>
                                    <p class="flex justify-between text-slate-600">Diverifikasi <b
                                            class="text-[#0B1F3A]">19</b></p>
                                </div>
                                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 xl:p-4">
                                    <p class="font-semibold text-[#0B1F3A]">Laporan keuangan</p>
                                    <p class="mt-2 flex justify-between text-slate-600">Triwulan I <b
                                            class="text-teal-700">Selesai</b></p>
                                    <p class="flex justify-between text-slate-600">Triwulan II <b
                                            class="text-blue-700">Draf</b></p>
                                </div>
                            </div>
                        </div>
                    </div>

                </figure>
            </div>
        </section>

        {{-- ============ TRUST INDICATOR ============ --}}
        <section class="border-y border-slate-200 bg-slate-50/60" aria-label="Keunggulan sistem">
            <ul
                class="grid w-full grid-cols-2 gap-x-3 gap-y-5 {{ $pad }} py-8 text-xs font-semibold text-[#0B1F3A] sm:text-sm lg:grid-cols-4 xl:text-base">
                @foreach (['logo' => 'Sistem Terintegrasi', 'aman' => 'Keamanan Data', 'monitor' => 'Monitoring
                Anggaran', 'laporan' => 'Pelaporan Digital'] as $key => $label)
                <li class="welcome-reveal flex items-center gap-3 lg:justify-center" data-welcome-reveal>
                    <span
                        class="welcome-trust-icon grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-white text-teal-600 shadow-sm ring-1 ring-slate-200 xl:h-9 xl:w-9"
                        style="--welcome-delay: {{ $loop->index * 180 }}ms">
                        <svg class="h-4 w-4 xl:h-5 xl:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="{{ $ikon[$key] }}" />
                        </svg>
                    </span>
                    {{ $label }}
                </li>
                @endforeach
            </ul>
        </section>

        {{-- ============ FEATURE SECTION ============ --}}
        <section id="fitur" class="w-full scroll-mt-16 {{ $pad }} py-16 sm:py-24">
            <div class="welcome-reveal max-w-2xl xl:max-w-3xl" data-welcome-reveal>
                <span class="text-xs font-bold uppercase tracking-wider text-blue-700">Fitur Utama</span>
                <h2
                    class="mt-2 text-2xl font-extrabold tracking-tight text-[#0B1F3A] sm:text-3xl lg:text-4xl xl:text-5xl">
                    Dari rencana anggaran sampai laporan
                </h2>
                <p class="mt-3 leading-7 text-slate-600 xl:text-lg xl:leading-8">
                    Empat modul yang mendukung pekerjaan kepala sekolah, bendahara, dan operator dalam satu alur kerja
                    terpadu.
                </p>
            </div>

            <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-12 xl:gap-6">
                @foreach ([
                ['rkas', 'E-RKAS', 'Digitalisasi perencanaan dan pengelolaan kegiatan anggaran.', 'lg:col-span-7'],
                ['monitor', 'Monitoring Anggaran', 'Pantau realisasi dan penggunaan anggaran secara terstruktur.',
                'lg:col-span-5'],
                ['rekanan', 'Database Rekanan', 'Pengelolaan data pihak ketiga secara terpusat dan rapi.',
                'lg:col-span-5'],
                ['laporan', 'Laporan Keuangan', 'Mempermudah administrasi dan pelaporan keuangan instansi.',
                'lg:col-span-7'],
                ] as [$key, $judul, $teks, $lebar])
                <article
                    data-welcome-reveal
                    style="animation-delay: {{ $loop->index * 90 }}ms"
                    class="welcome-reveal {{ $lebar }} group relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 xl:p-10 transition duration-200 hover:border-blue-300 hover:shadow-lg hover:shadow-blue-900/5">
                    <div class="absolute -right-8 -top-8 h-24 w-24 rounded-full bg-blue-50 opacity-0 transition group-hover:opacity-100"
                        aria-hidden="true"></div>
                    <div class="relative">
                        <span
                            class="welcome-feature-icon inline-grid h-11 w-11 place-items-center rounded-xl bg-[#0B1F3A] text-teal-300 shadow-sm xl:h-12 xl:w-12"
                            style="--welcome-delay: {{ $loop->index * 220 }}ms">
                            <svg class="h-5 w-5 xl:h-6 xl:w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="{{ $ikon[$key] }}" />
                            </svg>
                        </span>
                        <h3 class="mt-6 text-lg font-bold text-[#0B1F3A] xl:text-xl">{{ $judul }}</h3>
                        <p class="mt-2 max-w-md text-sm leading-6 text-slate-600 xl:max-w-lg xl:text-base xl:leading-7">
                            {{ $teks }}</p>
                    </div>
                </article>
                @endforeach
            </div>
        </section>

        {{-- ============ CTA SECTION ============ --}}
        <section id="mulai" class="scroll-mt-16 w-full {{ $pad }} pb-16 sm:pb-24">
            <div
                class="relative overflow-hidden rounded-3xl bg-[#0B1F3A] px-6 py-12 sm:px-10 sm:py-14 lg:px-16 lg:py-16 xl:px-20 xl:py-20">
                <div class="absolute inset-0 bg-grid opacity-10" aria-hidden="true"></div>
                <div class="welcome-glow-one absolute -right-20 -top-20 h-64 w-64 rounded-full bg-teal-500/20 blur-3xl"
                    aria-hidden="true"></div>
                <div class="welcome-glow-two absolute -bottom-24 -left-10 h-64 w-64 rounded-full bg-blue-600/30 blur-3xl"
                    aria-hidden="true"></div>

                <div class="welcome-reveal relative flex flex-col gap-8 lg:flex-row lg:items-center lg:justify-between"
                    data-welcome-reveal>
                    <div class="max-w-xl xl:max-w-2xl">
                        <h2
                            class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl lg:text-4xl xl:text-5xl">
                            Mulai kelola keuangan sekolah secara digital
                        </h2>
                        <p class="mt-4 leading-7 text-slate-300 xl:text-lg xl:leading-8">
                            Masuk ke portal untuk menyusun rencana, memantau realisasi, dan menyiapkan laporan keuangan
                            instansi Anda.
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-col gap-3 sm:flex-row">
                        @auth
                        <a href="{{ url('/dashboard') }}"
                            class="{{ $btn }} bg-white text-[#0B1F3A] shadow-lg shadow-black/10 hover:bg-slate-100">Buka
                            Dashboard</a>
                        @else
                        <a href="{{ route('login') }}"
                            class="{{ $btn }} bg-white text-[#0B1F3A] shadow-lg shadow-black/10 hover:bg-slate-100">Login</a>
                        @if (Route::has('register'))
                        <a href="{{ route('register') }}"
                            class="{{ $btn }} border border-white/30 text-white hover:bg-white/10">Daftar Instansi</a>
                        @endif
                        @endauth
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- ============ FOOTER ============ --}}
    <footer id="kontak" class="scroll-mt-16 border-t border-slate-200 bg-slate-50/60">
        <div
            class="grid w-full gap-10 {{ $pad }} py-12 text-sm sm:grid-cols-2 md:grid-cols-3 xl:gap-16 xl:py-16 xl:text-base">
            <div>
                <div class="flex items-center gap-2.5 font-extrabold text-[#0B1F3A]">
                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-[#0B1F3A] text-teal-300">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                            stroke-linecap="round" aria-hidden="true">
                            <path d="{{ $ikon['logo'] }}" />
                        </svg>
                    </span>
                    SI-KEUANGAN
                </div>
                <p class="mt-4 max-w-xs leading-6 text-slate-600 xl:max-w-sm">
                    Sistem Informasi Keuangan Instansi untuk perencanaan, realisasi, dan pelaporan keuangan sekolah.
                </p>
            </div>

            <nav aria-label="Navigasi bawah">
                <p class="font-bold text-[#0B1F3A]">Navigasi</p>
                <ul class="mt-3 space-y-2">
                    @foreach ($nav as $href => $label)
                    <li><a href="{{ $href }}" class="text-slate-600 transition-colors hover:text-blue-700">{{ $label
                            }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <div>
                <p class="font-bold text-[#0B1F3A]">Kontak</p>
                @if ($kontakEmail)
                <a href="mailto:{{ $kontakEmail }}" class="mt-3 block break-all text-slate-600 hover:text-blue-700">{{
                    $kontakEmail }}</a>
                @else
                <p class="mt-3 leading-6 text-slate-600">Hubungi administrator sistem di instansi Anda.</p>
                @endif

                @if (Route::has('privacy'))
                <a href="{{ route('privacy') }}" class="mt-4 block text-slate-600 hover:text-blue-700">Kebijakan
                    Privasi</a>
                @else
                <details class="mt-4">
                    <summary class="cursor-pointer font-medium text-slate-700 hover:text-blue-700">Kebijakan Privasi
                    </summary>
                    <p class="mt-2 leading-6 text-slate-600">Dokumen kebijakan privasi belum dipublikasikan. Tanyakan
                        kepada administrator sistem.</p>
                </details>
                @endif
            </div>
        </div>
        <div class="border-t border-slate-200">
            <p class="w-full {{ $pad }} py-5 text-center text-xs text-slate-500">
                &copy; {{ date('Y') }} SI-KEUANGAN. Hak cipta dilindungi.
            </p>
        </div>
    </footer>

    <script>
        (function () {
            const btn  = document.getElementById('menu-btn');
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

        (function () {
            const targets = document.querySelectorAll(
                '[data-welcome-reveal], [data-welcome-mockup], [data-welcome-bars]'
            );
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (reducedMotion || !('IntersectionObserver' in window)) {
                targets.forEach((target) => target.classList.add('is-visible'));
                return;
            }

            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                });
            }, {
                threshold: 0.15,
                rootMargin: '0px 0px -40px'
            });

            targets.forEach((target) => observer.observe(target));
        })();
    </script>
</body>

</html>