<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kebijakan Privasi | {{ config('app.name', 'SI-KEUANGAN') }}</title>
    <meta name="description"
        content="Kebijakan privasi penggunaan aplikasi SI-KEUANGAN.">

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
    </style>
</head>

<body class="min-h-screen bg-slate-50 text-slate-700">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 font-extrabold text-[#0B1F3A]">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-[#0B1F3A] text-teal-300">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 20V10m5 10V4m6 16v-7m5 7V8" />
                    </svg>
                </span>
                SI-KEUANGAN
            </a>
            <a href="{{ url('/') }}"
                class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700">
                Kembali ke Beranda
            </a>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
        <article class="rounded-2xl border border-slate-200 bg-white px-5 py-8 shadow-sm sm:px-8 lg:px-12 lg:py-10">
            <div class="border-b border-slate-200 pb-7">
                <p class="text-sm font-bold uppercase tracking-widest text-teal-700">Dokumen Kebijakan</p>
                <h1 class="mt-2 text-3xl font-extrabold text-[#0B1F3A] sm:text-4xl">Kebijakan Privasi</h1>
                <p class="mt-3 text-sm text-slate-500">Terakhir diperbarui: 26 Desember 2026</p>
            </div>

            <div class="mt-8 space-y-8 text-sm leading-7 sm:text-base">
                <section>
                    <h2 class="text-xl font-bold text-slate-900">1. Pendahuluan</h2>
                    <p class="mt-3">
                        Kebijakan Privasi ini menjelaskan cara SI-KEUANGAN mengumpulkan, menggunakan,
                        menyimpan, dan melindungi informasi yang diproses dalam sistem pengelolaan
                        keuangan sekolah atau instansi.
                    </p>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-slate-900">2. Informasi yang Dikumpulkan</h2>
                    <p class="mt-3">Aplikasi dapat memproses informasi berikut:</p>
                    <ul class="mt-3 list-disc space-y-2 pl-6">
                        <li>Identitas akun, nama pengguna, alamat email, dan peran akses.</li>
                        <li>Data sekolah atau instansi, pejabat, anggaran, kegiatan, rekanan, dan bendahara.</li>
                        <li>Data belanja, bukti transaksi, surat, pajak, penerimaan, serta dokumen pendukung.</li>
                        <li>Informasi teknis yang diperlukan untuk keamanan dan pencatatan aktivitas sistem.</li>
                    </ul>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-slate-900">3. Penggunaan Informasi</h2>
                    <p class="mt-3">Informasi digunakan untuk:</p>
                    <ul class="mt-3 list-disc space-y-2 pl-6">
                        <li>Mengelola autentikasi, otorisasi, dan hak akses pengguna.</li>
                        <li>Memproses perencanaan, pencatatan realisasi, dan pelaporan keuangan.</li>
                        <li>Menyusun dokumen, rekapitulasi, ekspor, serta bukti pertanggungjawaban.</li>
                        <li>Meningkatkan keamanan, ketersediaan, dan kualitas layanan aplikasi.</li>
                    </ul>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-slate-900">4. Penyimpanan dan Keamanan</h2>
                    <p class="mt-3">
                        Data disimpan pada sistem dan penyimpanan yang dikelola oleh instansi atau penyedia
                        hosting yang berwenang. Pengelola menerapkan kontrol akses serta langkah keamanan
                        yang wajar untuk membantu mencegah akses, perubahan, atau penghapusan data tanpa izin.
                    </p>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-slate-900">5. Berbagi Informasi</h2>
                    <p class="mt-3">
                        Informasi tidak dijual atau dibagikan untuk kepentingan iklan. Data dapat diakses oleh
                        pengguna yang mempunyai kewenangan sesuai peran dan dapat digunakan dalam laporan
                        atau dokumen resmi yang diterbitkan oleh instansi.
                    </p>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-slate-900">6. Hak Pengguna</h2>
                    <p class="mt-3">
                        Pengguna dapat memperbarui data profil yang tersedia dalam aplikasi dan mengajukan
                        koreksi atau penghapusan data kepada administrator instansi sesuai kewenangan,
                        ketentuan pengelolaan arsip, serta peraturan yang berlaku.
                    </p>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-slate-900">7. Perubahan Kebijakan</h2>
                    <p class="mt-3">
                        Kebijakan ini dapat diperbarui apabila terdapat perubahan fitur, proses pengelolaan
                        data, atau ketentuan hukum. Versi terbaru akan dipublikasikan pada halaman ini.
                    </p>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-slate-900">8. Kontak</h2>
                    <p class="mt-3">
                        Untuk pertanyaan mengenai penggunaan atau perlindungan data, silakan menghubungi
                        administrator SI-KEUANGAN pada instansi Anda.
                    </p>
                </section>
            </div>
        </article>
    </main>
</body>

</html>
