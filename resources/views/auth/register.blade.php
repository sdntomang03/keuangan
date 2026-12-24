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
    <title>Daftar | {{ $appName }}</title>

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
            <p class="text-lg font-extrabold tracking-tight">{{ $appName }}</p>

            <div class="max-w-md">
                <h2 class="text-4xl font-extrabold leading-tight tracking-tight">
                    Keuangan instansi, tercatat dan terpantau.
                </h2>

                <ul class="mt-10 divide-y divide-white/15 border-y border-white/15">
                    @foreach (['E-RKAS', 'Monitoring anggaran', 'Database rekanan', 'Laporan keuangan'] as $fitur)
                    <li class="flex items-center gap-3 py-3.5 text-blue-100">
                        <span class="h-2 w-2 rounded-sm bg-emerald-400" aria-hidden="true"></span>
                        {{ $fitur }}
                    </li>
                    @endforeach
                </ul>
            </div>

            <p class="text-sm text-blue-200">&copy; {{ date('Y') }} {{ $appName }}</p>
        </aside>

        {{-- Formulir --}}
        <main class="flex min-h-screen items-center justify-center px-6 py-12">
            <div class="w-full max-w-sm">
                <p class="lg:hidden mb-10 text-lg font-extrabold tracking-tight text-[#0B2559] dark:text-white">
                    {{ $appName }}</p>

                <h1 class="text-2xl font-extrabold tracking-tight">Buat akun baru</h1>
                <p class="mt-2 mb-8 text-sm text-slate-600 dark:text-slate-400">
                    Isi data berikut untuk mendaftar.
                </p>

                <form id="register-form" method="POST" action="{{ route('register') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="name" class="mb-1.5 block text-sm font-semibold">Nama lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required
                            maxlength="255" autofocus
                            autocomplete="name" class="{{ $field }} {{ $errors->has('name') ? $invalid : $normal }}"
                            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                        @error('name')
                        <p id="name-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-semibold">Email instansi</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required
                            maxlength="255" autocomplete="username" placeholder="nama@sekolah.sch.id"
                            class="{{ $field }} {{ $errors->has('email') ? $invalid : $normal }}" @error('email')
                            aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email')
                        <p id="email-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-semibold">Kata sandi</label>
                        <input id="password" name="password" type="password" required minlength="8"
                            autocomplete="new-password"
                            aria-describedby="password-hint @error('password') password-error @enderror"
                            class="{{ $field }} {{ $errors->has('password') ? $invalid : $normal }}" @error('password')
                            aria-invalid="true" @enderror>
                        <p id="password-hint" class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">Minimal 8
                            karakter.</p>
                        @error('password')
                        <p id="password-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold">Ulangi kata
                            sandi</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required
                            autocomplete="new-password" aria-describedby="match-status"
                            class="{{ $field }} {{ $errors->has('password_confirmation') ? $invalid : $normal }}">
                        <p id="match-status" class="mt-1.5 text-sm" aria-live="polite"></p>
                        @error('password_confirmation')
                        <p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-300">
                        <input type="checkbox" id="show-password"
                            class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700 dark:bg-slate-900">
                        Tampilkan kata sandi
                    </label>

                    <button type="submit" id="submit-button"
                        class="h-12 w-full rounded-lg bg-blue-800 text-sm font-bold text-white hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-wait disabled:opacity-70">
                        Daftar
                    </button>
                </form>

                <p
                    class="mt-8 border-t border-slate-200 dark:border-slate-800 pt-6 text-center text-sm text-slate-600 dark:text-slate-400">
                    Sudah punya akun?
                    <a href="{{ route('login') }}"
                        class="font-bold text-blue-700 dark:text-blue-400 hover:underline">Masuk</a>
                </p>
            </div>
        </main>
    </div>

    <script>
        const password = document.getElementById('password');
    const confirmation = document.getElementById('password_confirmation');
    const status = document.getElementById('match-status');
    const submit = document.getElementById('submit-button');

    document.getElementById('show-password').addEventListener('change', e => {
        password.type = confirmation.type = e.target.checked ? 'text' : 'password';
    });

    function checkMatch() {
        const filled = confirmation.value !== '';
        const same = password.value === confirmation.value;
        status.textContent = filled ? (same ? 'Kata sandi cocok.' : 'Kata sandi belum sama.') : '';
        status.className = 'mt-1.5 text-sm ' + (same ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400');
        confirmation.setCustomValidity(filled && !same ? 'Kata sandi belum sama.' : '');
    }
    password.addEventListener('input', checkMatch);
    confirmation.addEventListener('input', checkMatch);

    document.getElementById('register-form').addEventListener('submit', () => {
        submit.disabled = true;
        submit.textContent = 'Memproses...';
    });

    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        submit.textContent = 'Daftar';
    });
    </script>
</body>

</html>