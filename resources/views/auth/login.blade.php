<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    @php
    $appName = config('app.name', 'Laravel');
    @endphp
    <title>Masuk | {{ $appName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php
$field = 'block w-full h-12 rounded-lg border bg-white dark:bg-slate-900 px-3.5 text-base text-slate-900 dark:text-white
placeholder-slate-400 focus:ring-2 focus:ring-blue-700/20 focus:border-blue-700 dark:focus:border-blue-400
transition-colors duration-150';
$normal = 'border-slate-300 dark:border-slate-700';
$invalid = 'border-red-500 focus:border-red-500 focus:ring-red-500/20';
@endphp

<body class="antialiased bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100"
    style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif">
    <div class="min-h-screen lg:grid lg:grid-cols-[5fr_6fr]">

        {{-- Panel identitas (desktop) --}}
        <aside
            class="hidden lg:flex flex-col justify-between bg-[#0B2559] text-white p-12 xl:p-16 relative overflow-hidden">
            {{-- Ornamen latar halus --}}
            <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-blue-500/10 blur-3xl"
                aria-hidden="true"></div>
            <div class="pointer-events-none absolute -left-24 bottom-0 h-80 w-80 rounded-full bg-emerald-400/10 blur-3xl"
                aria-hidden="true"></div>

            <p class="relative text-lg font-extrabold tracking-tight">{{ $appName }}</p>

            <div class="relative max-w-md">
                <h2 class="text-4xl font-extrabold leading-tight tracking-tight">
                    Keuangan instansi, tercatat dan terpantau.
                </h2>

                {{-- Daftar fitur bergaya baris buku kas --}}
                <ul class="mt-10 divide-y divide-white/15 border-y border-white/15">
                    @foreach (['E-RKAS', 'Monitoring anggaran', 'Database rekanan', 'Laporan keuangan'] as $fitur)
                    <li class="flex items-center gap-3 py-3.5 text-blue-100">
                        <span class="h-2 w-2 rounded-sm bg-emerald-400" aria-hidden="true"></span>
                        {{ $fitur }}
                    </li>
                    @endforeach
                </ul>
            </div>

            <p class="relative text-sm text-blue-200">&copy; {{ date('Y') }} {{ $appName }}</p>
        </aside>

        {{-- Formulir --}}
        <main class="flex min-h-screen items-center justify-center px-6 py-12">
            <div class="w-full max-w-sm">
                <p class="lg:hidden mb-10 text-lg font-extrabold tracking-tight text-[#0B2559] dark:text-white">
                    {{ $appName }}</p>

                <h1 class="text-2xl font-extrabold tracking-tight">Masuk ke akun Anda</h1>
                <p class="mt-2 mb-8 text-sm text-slate-600 dark:text-slate-400">
                    Gunakan email instansi yang sudah terdaftar.
                </p>

                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form id="login-form" method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-semibold">Email instansi</label>
                        <div class="relative">
                            <span
                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400"
                                aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </span>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required
                                maxlength="255" autofocus
                                autocomplete="username" placeholder="nama@sekolah.sch.id"
                                class="{{ $field }} pl-11 {{ $errors->has('email') ? $invalid : $normal }}"
                                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        </div>
                        @error('email')
                        <p id="email-error"
                            class="mt-1.5 flex items-center gap-1.5 text-sm text-red-600 dark:text-red-400">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label for="password" class="text-sm font-semibold">Kata sandi</label>
                            @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}"
                                class="text-sm font-semibold text-blue-700 dark:text-blue-400 hover:underline">
                                Lupa sandi?
                            </a>
                            @endif
                        </div>
                        <div class="relative">
                            <span
                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400"
                                aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </span>
                            <input id="password" name="password" type="password" required
                                maxlength="255"
                                autocomplete="current-password"
                                class="{{ $field }} pl-11 pr-12 {{ $errors->has('password') ? $invalid : $normal }}"
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                            <button type="button" id="toggle-password" aria-controls="password"
                                aria-label="Tampilkan kata sandi"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 rounded-md transition-colors duration-150">
                                {{-- Ikon mata (tersembunyi) --}}
                                <svg id="icon-show" class="h-5 w-5" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                {{-- Ikon mata dicoret (ditampilkan) --}}
                                <svg id="icon-hide" class="h-5 w-5 hidden" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </button>
                        </div>
                        <p id="caps-warning"
                            class="mt-1.5 hidden items-center gap-1.5 text-sm text-amber-700 dark:text-amber-400">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01M5.07 19h13.86a2 2 0 001.74-2.99l-6.93-12a2 2 0 00-3.48 0l-6.93 12A2 2 0 005.07 19z" />
                            </svg>
                            Caps Lock aktif.
                        </p>
                        @error('password')
                        <p id="password-error"
                            class="mt-1.5 flex items-center gap-1.5 text-sm text-red-600 dark:text-red-400">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="remember" @checked(old('remember'))
                            class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700 dark:bg-slate-900 cursor-pointer">
                        Ingat saya
                    </label>

                    <button type="submit" id="submit-button"
                        class="h-12 w-full rounded-lg bg-blue-800 text-sm font-bold text-white hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-wait disabled:opacity-70 transition-colors duration-150">
                        Masuk
                    </button>
                </form>

                @if (Route::has('register'))
                <p
                    class="mt-8 border-t border-slate-200 dark:border-slate-800 pt-6 text-center text-sm text-slate-600 dark:text-slate-400">
                    Belum terdaftar?
                    <a href="{{ route('register') }}"
                        class="font-bold text-blue-700 dark:text-blue-400 hover:underline">Daftarkan instansi</a>
                </p>
                @endif
            </div>
        </main>
    </div>

    <script>
        const password = document.getElementById('password');
        const toggle = document.getElementById('toggle-password');
        const iconShow = document.getElementById('icon-show');
        const iconHide = document.getElementById('icon-hide');
        const caps = document.getElementById('caps-warning');
        const submit = document.getElementById('submit-button');

        toggle.addEventListener('click', () => {
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            iconShow.classList.toggle('hidden', show);
            iconHide.classList.toggle('hidden', !show);
            toggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });

        ['keydown', 'keyup'].forEach(type => password.addEventListener(type, e => {
            if (e.getModifierState) caps.classList.toggle('hidden', !e.getModifierState('CapsLock'));
        }));
        password.addEventListener('blur', () => caps.classList.add('hidden'));

        // Cegah klik ganda saat proses masuk
        document.getElementById('login-form').addEventListener('submit', () => {
            submit.disabled = true;
            submit.textContent = 'Memproses...';
        });

        // Pulihkan tombol bila pengguna kembali lewat tombol Back
        window.addEventListener('pageshow', () => {
            submit.disabled = false;
            submit.textContent = 'Masuk';
        });
    </script>
</body>

</html>