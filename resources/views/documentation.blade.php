<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dokumentasi Fitur | {{ config('app.name', 'SI-KEUANGAN') }}</title>
    <meta name="description"
        content="Dokumentasi seluruh fitur SI-KEUANGAN untuk pengelolaan keuangan instansi dan sekolah.">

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

        .doc-card {
            scroll-margin-top: 96px;
        }
    </style>
</head>

@php
$sections = [
    'Akun & Hak Akses' => [
        'Autentikasi pengguna, verifikasi email, profil, perubahan kata sandi, dan pengelolaan sesi.',
        'Hak akses menggunakan permission dan peran, misalnya admin, bendahara, pelaku transaksi, dan pelatih ekskul.',
        'Super admin dapat mengelola sekolah, pengguna, anggaran, data master, dan pembukaan atau penutupan triwulan.',
    ],
    'Dashboard & Anggaran Aktif' => [
        'Ringkasan keuangan, pencarian anggaran aktif, pemilihan tahun anggaran, serta pemilihan triwulan.',
        'Perubahan konteks anggaran dan triwulan digunakan untuk membatasi data transaksi yang ditampilkan.',
        'Dashboard menampilkan indikator realisasi dan informasi pembukuan yang relevan dengan periode aktif.',
    ],
    'Profil & Pengaturan Sekolah' => [
        'Mengelola identitas sekolah, alamat, pejabat, bendahara, rekening, penomoran, triwulan aktif, dan sumber dana.',
        'Mengunggah logo instansi dari halaman Settings. Logo dapat digunakan sebagai fallback pada dokumen LPJ.',
        'Mengatur pembulatan harga sekolah serta pejabat yang berlaku pada tahun anggaran tertentu.',
        'Mendaftarkan atau memperbarui daftar rekanan dan referensi kegiatan melalui impor dan formulir.',
    ],
    'Perencanaan & RKAS' => [
        'Membuat dan mengelola sumber dana, kegiatan, sub-program, korek rekening, komponen, volume, satuan, dan harga.',
        'Mengimpor data kegiatan atau komponen serta mendownload template dan data komponen JSON.',
        'Melihat dashboard perencanaan, rekap anggaran, rincian korek, rincian komponen, dan laporan RKAS.',
        'Melakukan penyesuaian/penggeseran pagu beserta pengecekan dan peninjauan komponen duplikat.',
    ],
    'AKB & Perbandingan' => [
        'Menyusun Alokasi Kebutuhan Belanja dari RKAS.',
        'Mengimpor, menghasilkan, mencetak, dan mengekspor AKB dalam format Excel atau format Arkas.',
        'Melihat rincian per komponen, rincian per korek, ringkasan, dan perbandingan perubahan AKB.',
        'Menyelesaikan rekonsiliasi data serta memantau hasil pembandingan anggaran.',
    ],
    'Input Belanja & Talangan' => [
        'Menambah, mengedit, menghapus, melihat detail, dan memposting transaksi belanja pada triwulan aktif.',
        'Memilih rekanan, rekening, kegiatan, komponen, pajak, rincian harga, volume, dan bukti transaksi.',
        'Mengubah nomor bukti pada transaksi posted tanpa mengubah transaksi pada triwulan nonaktif atau tutup buku.',
        'Mengelola talangan serta mencetak dokumen talangan dan menelusuri relasi suratnya.',
    ],
    'BKU & Penerimaan Dana' => [
        'Mencatat penerimaan dana ke Buku Kas Umum beserta nomor bukti, tanggal, uraian, dan nominal.',
        'Melihat debit, kredit, dan saldo berjalan pada filter triwulan tertentu.',
        'Mengedit atau menghapus penerimaan sesuai aturan urutan transaksi dan status tutup buku.',
        'Membatalkan posting belanja untuk mengembalikan transaksi ke draft beserta pembatalan catatan pajak terkait.',
    ],
    'NPD & Monitoring Penarikan' => [
        'Membuat surat NPD dan mengajukan pencairan dana berdasarkan kegiatan serta pagu anggaran.',
        'Memantau daftar NPD, nomor NPD, tanggal, nilai, status, pagu, realisasi, dan sisa anggaran.',
        'Memfilter atau mengekspor NPD dan menghapus NPD triwulan apabila belum ada transaksi belanja yang melarang penghapusan.',
    ],
    'Pajak & Surat Setor (STS)' => [
        'Memantau transaksi pajak yang siap diterima atau disetorkan.',
        'Mencatat, mengubah, dan menghapus setoran pajak serta mencetak rekap pajak.',
        'Mengelola Surat Tanda Setoran beserta tanggal, nomor bukti, uraian, dan nominal.',
    ],
    'Realisasi & Rekap Belanja' => [
        'Melihat realisasi per komponen, kode rekening, dan jenis belanja dalam periode/tahun.',
        'Mencetak atau mengekspor laporan realisasi beserta rincian SPJ.',
        'Melihat rekap per rekanan dan mengekspor detail satu rekanan atau seluruh rekanan sesuai triwulan.',
        'Laporan menampilkan data pada anggaran aktif dan filter TW yang dipilih.',
    ],
    'Persuratan SPJ & Cover LPJ' => [
        'Mengelola surat Permintaan Harga, Negosiasi Harga, Surat Pesanan, BAPB, dan surat lainnya.',
        'Mengatur penomoran surat per tahun dan triwulan, mencetak surat satuan atau parsial, serta mengelola surat massal.',
        'Membuat daftar lampiran SPJ dan mengelola dokumen, foto bukti, serta rekap surat triwulan.',
        'Mencetak cover LPJ dengan pilihan logo instansi atau logo upload, lengkap preview logo.',
    ],
    'Ekskul & Laporan Kegiatan' => [
        'Mengelola data pelatih, jenis ekstrakurikuler, harga/rehon, rekanan, dan SPJ ekskul.',
        'Menambah belanja ekskul beserta rincian pajak dan honor.',
        'Mengelola detail pertemuan, materi, tanggal kegiatan, dan foto kegiatan.',
        'Mencetak laporan ekskul, absensi, kwitansi, laporan sederhana, serta foto kegiatan per jumlah pertemuan.',
    ],
    'Persediaan & Arkas' => [
        'Mencatat dan melaporkan persediaan beserta ekspor data.',
        'Melihat komponen dan data Arkas untuk kebutuhan format administrasi barang.',
        'Mengimpor master Arkas, memperbarui pemetaan komponen, dan mengubah status proses.',
    ],
    'Laporan Bulanan & Tutup Buku' => [
        'Membuat laporan bulanan, mengedit atau menghapus catatan laporan, serta mencetak realisasi bulanan.',
        'Menambahkan lampiran dan mengelola lampiran lama pada laporan.',
        'Administrator atau bendahara berwenang menutup dan membuka kembali triwulan pada anggaran tertentu.',
        'Setelah ditutup, perubahan belanja, BKU, pajak, penerimaan, NPD, surat, dan transaksi pada triwulan terkait dibatasi.',
    ],
];
@endphp

<body class="min-h-screen bg-slate-50 text-slate-700">
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 font-extrabold text-[#0B1F3A]">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-[#0B1F3A] text-teal-300">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                        stroke-linecap="round" aria-hidden="true">
                        <path d="M4 20V10m5 10V4m6 16v-7m5 7V8" />
                    </svg>
                </span>
                SI-KEUANGAN
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('privacy') }}"
                    class="hidden rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-blue-700 sm:block">
                    Kebijakan Privasi
                </a>
                <a href="{{ url('/') }}"
                    class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700">
                    Beranda
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
        <div class="mb-8 rounded-3xl bg-[#0B1F3A] px-6 py-9 text-white sm:px-10 lg:px-12">
            <p class="text-sm font-bold uppercase tracking-widest text-teal-300">Panduan Sistem</p>
            <h1 class="mt-3 max-w-3xl text-3xl font-extrabold sm:text-4xl">Dokumentasi Fitur SI-KEUANGAN</h1>
            <p class="mt-4 max-w-3xl leading-7 text-slate-200">
                Ringkasan seluruh modul untuk membantu pengguna memahami alur perencanaan, pencatatan,
                pembukuan, pelaporan, persuratan, dan pengelolaan data instansi.
            </p>
            <label class="mt-6 block max-w-xl">
                <span class="sr-only">Cari dokumentasi</span>
                <input id="documentation-search" type="search" placeholder="Cari fitur dokumentasi..."
                    class="w-full rounded-xl border-0 bg-white px-4 py-3 text-sm text-slate-800 shadow-lg outline-none ring-2 ring-transparent placeholder:text-slate-400 focus:ring-teal-400">
            </label>
        </div>

        <div class="grid gap-8 lg:grid-cols-[240px_minmax(0,1fr)]">
            <aside class="lg:sticky lg:top-24 lg:h-fit">
                <nav class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"
                    aria-label="Daftar fitur dokumentasi">
                    <p class="px-2 pb-3 text-xs font-bold uppercase tracking-widest text-slate-400">Daftar Modul</p>
                    <div class="max-h-[calc(100vh-190px)] space-y-1 overflow-y-auto pr-1">
                        @foreach ($sections as $title => $items)
                        @php $anchor = 'modul-' . ($loop->index + 1); @endphp
                        <a href="#{{ $anchor }}"
                            class="documentation-nav block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-blue-700">
                            {{ $title }}
                        </a>
                        @endforeach
                    </div>
                </nav>
            </aside>

            <div class="space-y-5">
                @foreach ($sections as $title => $items)
                @php $anchor = 'modul-' . ($loop->index + 1); @endphp
                <section id="{{ $anchor }}" class="doc-card documentation-card rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <div class="flex items-start gap-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-sm font-extrabold text-blue-700">
                            {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                        </span>
                        <div>
                            <h2 class="text-xl font-extrabold text-[#0B1F3A] sm:text-2xl">{{ $title }}</h2>
                            <ul class="mt-4 list-disc space-y-2 pl-5 text-sm leading-7 text-slate-600 sm:text-base">
                                @foreach ($items as $item)
                                <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </section>
                @endforeach

                <div id="documentation-empty"
                    class="hidden rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                    Modul atau fitur yang dicari tidak ditemukan.
                </div>
            </div>
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-6 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <span>&copy; {{ date('Y') }} SI-KEUANGAN</span>
            <div class="flex gap-4">
                <a href="{{ route('privacy') }}" class="hover:text-blue-700">Kebijakan Privasi</a>
                <a href="{{ url('/') }}" class="hover:text-blue-700">Beranda</a>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const search = document.getElementById('documentation-search');
            const cards = Array.from(document.querySelectorAll('.documentation-card'));
            const navLinks = Array.from(document.querySelectorAll('.documentation-nav'));
            const empty = document.getElementById('documentation-empty');

            search.addEventListener('input', function () {
                const keyword = this.value.trim().toLowerCase();
                let visibleCount = 0;

                cards.forEach(function (card) {
                    const visible = !keyword || card.textContent.toLowerCase().includes(keyword);
                    card.classList.toggle('hidden', !visible);
                    if (visible) {
                        visibleCount++;
                    }

                    const title = card.querySelector('h2')?.textContent.trim();
                    navLinks.forEach(function (link) {
                        if (title && link.textContent.trim() === title) {
                            link.classList.toggle('hidden', !visible);
                        }
                    });
                });

                empty.classList.toggle('hidden', visibleCount !== 0);
            });
        });
    </script>
</body>

</html>
