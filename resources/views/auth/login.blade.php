<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | SI-KEUANGAN</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php
$field = 'block w-full h-12 rounded-lg border bg-white dark:bg-slate-900 px-3.5 text-base text-slate-900 dark:text-white
placeholder-slate-400 focus:ring-2 focus:ring-blue-700/20 focus:border-blue-700 dark:focus:border-blue-400';
$normal = 'border-slate-300 dark:border-slate-700';
$invalid = 'border-red-500';
@endphp

<body class="antialiased bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100"
    style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif">
    <div class="min-h-screen lg:grid lg:grid-cols-[5fr_6fr]">

        {{-- Panel identitas (desktop) --}}
        <aside class="hidden lg:flex flex-col justify-between bg-[#0B2559] text-white p-12 xl:p-16">
            <p class="text-lg font-extrabold tracking-tight">SI-KEUANGAN</p>

            <div class="max-w-md">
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

            <p class="text-sm text-blue-200">&copy; {{ date('Y') }} SI-KEUANGAN</p>
        </aside>

        {{-- Formulir --}}
        <main class="flex min-h-screen items-center justify-center px-6 py-12">
            <div class="w-full max-w-sm">
                <p class="lg:hidden mb-10 text-lg font-extrabold tracking-tight text-[#0B2559] dark:text-white">
                    SI-KEUANGAN</p>

                <h1 class="text-2xl font-extrabold tracking-tight">Masuk ke akun Anda</h1>
                <p class="mt-2 mb-8 text-sm text-slate-600 dark:text-slate-400">
                    Gunakan email instansi yang sudah terdaftar.
                </p>

                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form id="login-form" method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-semibold">Email instansi</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                            autocomplete="username" placeholder="nama@sekolah.sch.id"
                            class="{{ $field }} {{ $errors->has('email') ? $invalid : $normal }}" @error('email')
                            aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email')
                        <p id="email-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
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
                            <input id="password" name="password" type="password" required
                                autocomplete="current-password"
                                class="{{ $field }} pr-28 {{ $errors->has('password') ? $invalid : $normal }}"
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                            <button type="button" id="toggle-password" aria-controls="password"
                                class="absolute inset-y-1 right-1 rounded-md px-3 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-700">
                                Tampilkan
                            </button>
                        </div>
                        <p id="caps-warning" class="mt-1.5 hidden text-sm text-amber-700 dark:text-amber-400">Caps Lock
                            aktif.</p>
                        @error('password')
                        <p id="password-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-300">
                        <input type="checkbox" name="remember" @checked(old('remember'))
                            class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700 dark:bg-slate-900">
                        Ingat saya
                    </label>

                    <button type="submit" id="submit-button"
                        class="h-12 w-full rounded-lg bg-blue-800 text-sm font-bold text-white hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-wait disabled:opacity-70">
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
    const caps = document.getElementById('caps-warning');
    const submit = document.getElementById('submit-button');

    toggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.textContent = show ? 'Sembunyikan' : 'Tampilkan';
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