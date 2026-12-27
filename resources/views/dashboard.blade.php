<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Dashboard Keuangan') }}
        </h2>
    </x-slot>

    @php
    $tw_aktif = $triwulanAktif ?? 0;
    $periode = $tw_aktif >= 1 && $tw_aktif <= 4 ? 'TW ' .$tw_aktif : 'Tahunan' ; $sumberDana=strtoupper($anggaran->
        singkatan ?? '-');

        $rekapLabels = []; $rekapAnggaran = []; $rekapRealisasi = []; $rekapPersentase = [];
        $totalSemuaAnggaran = 0; $totalSemuaRealisasi = 0;

        foreach ($dataRkas as $idbl => $items) {
        $anggaranNominal = $items->sum('total_anggaran');
        $realisasiNominal = $items->sum('total_realisasi');
        $rekapLabels[] = $items->first()->kegiatan->namagiat ?? 'Kegiatan '.$idbl;
        $rekapAnggaran[] = $anggaranNominal;
        $rekapRealisasi[] = $realisasiNominal;
        $rekapPersentase[] = $anggaranNominal > 0 ? round($realisasiNominal / $anggaranNominal * 100, 1) : 0;
        $totalSemuaAnggaran += $anggaranNominal;
        $totalSemuaRealisasi += $realisasiNominal;
        }

        $persentaseTotal = $totalSemuaAnggaran > 0 ? round($totalSemuaRealisasi / $totalSemuaAnggaran * 100, 1) : 0;
        $tinggiRekap = max(320, count($rekapLabels) * 56 + 60);
        $warnaJenis = ['#6366F1', '#14B8A6', '#F59E0B', '#EC4899', '#3B82F6', '#94A3B8'];

        $card = 'rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm';
        $judul = 'text-base font-semibold text-gray-900 dark:text-white';
        $sub = 'text-sm text-gray-500 dark:text-gray-400';
        $tombol = 'shrink-0 rounded-lg border border-gray-200 dark:border-gray-600 px-3 py-2 text-sm font-medium
        text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus-visible:ring-2
        focus-visible:ring-indigo-500';
        @endphp

        <div class="min-h-screen bg-gray-50 dark:bg-gray-900 py-6 lg:py-8">
            <div class="mx-auto w-full max-w-[1920px] space-y-6 px-4 sm:px-6 lg:px-8 xl:px-10 2xl:px-12">

                {{-- 1. Identitas sekolah + filter periode --}}
                <section class="rounded-2xl bg-gradient-to-r from-indigo-600 to-blue-600 text-white shadow-sm">
                    <div class="flex flex-col gap-4 p-5 sm:p-6 lg:flex-row lg:items-center lg:justify-between">
                        <div class="min-w-0">
                            <h3 class="text-2xl font-bold tracking-tight">{{ $setting->nama_sekolah ?? 'Nama Sekolah
                                Belum Diatur' }}</h3>
                            <p class="mt-1 text-sm text-indigo-100">Sumber dana {{ $sumberDana }}, tahun anggaran {{
                                $anggaran->tahun ?? '-' }}</p>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <form method="GET" action="{{ route('dashboard') }}">
                                <label for="tw" class="sr-only">Periode triwulan</label>
                                <select id="tw" name="tw" onchange="this.form.submit()"
                                    class="w-full sm:w-52 cursor-pointer rounded-lg border-0 bg-white py-2.5 pl-3 pr-10 text-sm font-medium text-gray-800 focus:ring-2 focus:ring-white">
                                    <option value="tahun" @selected(($tw ?? 'tahun' )=='tahun' )>Tahunan (semua)
                                    </option>
                                    @foreach (range(1, 4) as $i)
                                    <option value="{{ $i }}" @selected(($tw ?? '' )==$i)>Triwulan {{ $i }}</option>
                                    @endforeach
                                </select>
                            </form>
                            <a href="{{ route('sekolah.index') }}"
                                class="rounded-lg border border-white/30 bg-white/10 px-4 py-2.5 text-center text-sm font-medium hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                Pengaturan profil
                            </a>
                        </div>
                    </div>

                    <dl class="grid gap-4 border-t border-white/15 px-5 py-4 text-sm sm:grid-cols-2 sm:px-6">
                        <div>
                            <dt class="text-indigo-200">Kepala Sekolah</dt>
                            <dd class="font-semibold">{{ $setting->nama_kepala_sekolah ?? 'Belum Diisi' }}</dd>
                            <dd class="text-xs text-indigo-200">NIP. {{ $setting->nip_kepala_sekolah ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-indigo-200">Bendahara</dt>
                            <dd class="font-semibold">{{ $setting->nama_bendahara ?? 'Belum Diisi' }}</dd>
                            <dd class="text-xs text-indigo-200">NIP. {{ $setting->nip_bendahara ?? '-' }}</dd>
                        </div>
                    </dl>
                </section>

                {{-- 2. Ringkasan angka utama --}}
                <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="{{ $card }} p-5">
                        <p class="{{ $sub }}">Saldo BKU ({{ $periode }})</p>
                        <p class="counter-currency mt-2 text-2xl font-bold tabular-nums text-blue-600 dark:text-blue-400"
                            data-target="{{ $saldoBku }}">Rp 0</p>
                        <a href="{{ $tw === 'tahun' ? route('bku.index') : route('bku.index', ['tw' => $tw]) }}"
                            class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">
                            Buka Buku Kas Umum
                        </a>
                    </div>
                    <div class="{{ $card }} p-5">
                        <p class="{{ $sub }}">Total pagu</p>
                        <p class="counter-currency mt-2 text-2xl font-bold tabular-nums text-gray-900 dark:text-white"
                            data-target="{{ $stats['active']['pagu'] ?? 0 }}">Rp 0</p>
                    </div>
                    <div class="{{ $card }} p-5">
                        <p class="{{ $sub }}">Realisasi belanja BKU ({{ $periode }})</p>
                        <p class="counter-currency mt-2 text-2xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400"
                            data-target="{{ $stats['active']['realisasi'] ?? 0 }}">Rp 0</p>
                        <p class="mt-2 text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                            *Berdasarkan realisasi yang sudah diposted di BKU.
                        </p>
                    </div>
                    <div class="{{ $card }} p-5">
                        <p class="{{ $sub }}">Pajak ({{ $periode }})</p>
                        <p class="counter-currency mt-2 text-2xl font-bold tabular-nums text-rose-600 dark:text-rose-400"
                            data-target="{{ $stats['active']['pajak'] ?? 0 }}">Rp 0</p>
                    </div>
                </section>

                {{-- 3. Grafik realisasi, lebar penuh --}}
                <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                    <div class="{{ $card }}">
                        <div class="border-b border-gray-100 dark:border-gray-700 p-5 sm:p-6">
                            <div class="flex flex-wrap items-end justify-between gap-3">
                                <div>
                                    <h3 class="{{ $judul }}">Realisasi per kegiatan</h3>
                                    <p class="{{ $sub }}">Perbandingan anggaran dan penyerapan dana.</p>
                                </div>
                                <p
                                    class="text-2xl font-bold tabular-nums {{ $persentaseTotal >= 50 ? 'text-emerald-600' : 'text-orange-500' }}">
                                    {{ number_format($persentaseTotal, 1, ',', '.') }}%
                                    <span class="text-sm font-normal text-gray-500">terserap</span>
                                </p>
                            </div>
                            <div class="mt-4 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                <div class="h-full rounded-full {{ $persentaseTotal >= 50 ? 'bg-emerald-500' : 'bg-orange-500' }}"
                                    style="width: {{ min(100, $persentaseTotal) }}%"></div>
                            </div>
                            <div
                                class="mt-2 flex flex-wrap justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
                                <p>Realisasi: <span class="counter-currency font-semibold"
                                        data-target="{{ $totalSemuaRealisasi }}">Rp 0</span></p>
                                <p>Anggaran: <span class="counter-currency font-semibold"
                                        data-target="{{ $totalSemuaAnggaran }}">Rp 0</span></p>
                            </div>
                        </div>
                        <div class="max-h-[32rem] overflow-y-auto p-5 sm:p-6">
                            <div class="relative w-full" style="height: {{ $tinggiRekap }}px">
                                <canvas id="rekapChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="{{ $card }}">
                        <div class="border-b border-gray-100 dark:border-gray-700 p-5 sm:p-6">
                            <h3 class="{{ $judul }}">Realisasi per kode rekening</h3>
                            <p class="{{ $sub }}">Total belanja posted berdasarkan kode rekening pada {{ $periode }}.
                            </p>
                        </div>
                        <div class="max-h-[32rem] overflow-y-auto p-5 sm:p-6">
                            @if($rekapKorek->isNotEmpty())
                            <div class="relative w-full" style="height: {{ max(320, count($rekapKorek) * 56 + 60) }}px">
                                <canvas id="rekapKorekChart"></canvas>
                            </div>
                            @else
                            <div
                                class="flex h-80 items-center justify-center rounded-xl bg-gray-50 dark:bg-gray-900/40">
                                <p class="{{ $sub }}">Belum ada realisasi pada periode ini.</p>
                            </div>
                            @endif
                        </div>
                    </div>
                </section>

                {{-- 4. Belanja, pajak, rekanan: tiga kartu setara --}}
                <section class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
                    <div class="{{ $card }} flex flex-col p-5 sm:p-6">
                        <h3 class="{{ $judul }}">Status belanja</h3>
                        <p class="{{ $sub }}">{{ $sumberDana }}, {{ $periode }}</p>
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $jumlahInputBelanja }}
                                </p>
                                <p class="text-xs text-gray-500">Total input</p>
                            </div>
                            <div>
                                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{
                                    $jumlahPostedBelanja }}</p>
                                <p class="text-xs text-gray-500">Sudah posted BKU</p>
                            </div>
                        </div>
                        <div class="relative mt-auto h-48 pt-4">
                            <canvas id="statusBelanjaChart"></canvas>
                        </div>
                    </div>

                    <div class="{{ $card }} flex flex-col p-5 sm:p-6">
                        <h3 class="{{ $judul }}">Status pajak</h3>
                        <p class="{{ $sub }}">{{ $sumberDana }}, {{ $periode }}</p>
                        @php
                        $selisihPajak = (float) $totalPajakDiterima - (float) $totalPajakDisetor;
                        $pajakBelumSeimbang = abs($selisihPajak) > 0.01;
                        @endphp
                        @if($pajakBelumSeimbang)
                        <div class="mt-3 flex items-center gap-2 rounded-lg border border-rose-300 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 animate-pulse dark:border-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                            <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                            Pajak belum seimbang — selisih Rp {{ number_format(abs($selisihPajak), 0, ',', '.') }}
                        </div>
                        @endif
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div>
                                <p class="counter-currency text-base font-bold tabular-nums text-blue-600 dark:text-blue-400"
                                    data-target="{{ $totalPajakDiterima }}">Rp 0</p>
                                <p class="text-xs text-gray-500">Sudah diterima</p>
                            </div>
                            <div>
                                <p class="counter-currency text-base font-bold tabular-nums text-violet-600 dark:text-violet-400"
                                    data-target="{{ $totalPajakDisetor }}">Rp 0</p>
                                <p class="text-xs text-gray-500">Sudah disetor</p>
                            </div>
                        </div>
                        <div class="relative mt-auto h-48 pt-4">
                            <canvas id="statusPajakChart"></canvas>
                        </div>
                    </div>

                    <div class="{{ $card }} p-5 sm:p-6 md:col-span-2 xl:col-span-1">
                        <h3 class="{{ $judul }}">Rekap per rekanan</h3>
                        <p class="{{ $sub }}">Transaksi yang sudah posted</p>
                        <ul class="mt-3 max-h-64 divide-y divide-gray-100 dark:divide-gray-700 overflow-y-auto pr-1">
                            @forelse ($rekapRekanan as $rekap)
                            <li class="flex items-center justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-800 dark:text-gray-200"
                                        title="{{ $rekap->nama_rekanan }}">{{ $rekap->nama_rekanan }}</p>
                                    <p class="text-xs text-gray-500">{{ $rekap->jumlah }} transaksi</p>
                                </div>
                                <span
                                    class="counter-currency shrink-0 text-sm font-semibold tabular-nums text-gray-900 dark:text-white"
                                    data-target="{{ $rekap->total }}">Rp 0</span>
                            </li>
                            @empty
                            <li class="py-6 text-center {{ $sub }}">Belum ada transaksi posted pada periode ini.</li>
                            @endforelse
                        </ul>
                    </div>
                </section>

                {{-- 5. Persuratan dan ekskul --}}
                <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div class="{{ $card }} p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h3 class="{{ $judul }}">Persuratan SPJ</h3>
                                <p class="{{ $sub }}">{{ $jumlahSurat }} surat, {{ $periode }}</p>
                            </div>
                            <a href="{{ route('surat.daftar') }}" target="_blank" class="{{ $tombol }}">Buka
                                persuratan</a>
                        </div>
                        <div class="relative mt-5 h-48">
                            <canvas id="suratJenisChart"></canvas>
                        </div>
                        <ul class="mt-4 max-h-56 divide-y divide-gray-100 dark:divide-gray-700 overflow-y-auto pr-1">
                            @forelse ($suratPerJenis as $jenis)
                            <li class="flex items-center gap-3 py-2.5 text-sm">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full"
                                    style="background: {{ $warnaJenis[$loop->index % 6] }}"></span>
                                <span class="min-w-0 flex-1 truncate text-gray-700 dark:text-gray-300">{{ $jenis->jenis
                                    }}</span>
                                <span class="font-semibold tabular-nums text-gray-900 dark:text-white">{{ $jenis->jumlah
                                    }}</span>
                            </li>
                            @empty
                            <li class="py-6 text-center {{ $sub }}">Belum ada surat pada periode ini.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="{{ $card }} p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h3 class="{{ $judul }}">SPJ ekskul</h3>
                                <p class="{{ $sub }}">{{ $jumlahSpjEkskul }} SPJ, {{ $jumlahPertemuanEkskul }} pertemuan
                                </p>
                                <p class="{{ $sub }}">Total honor <span class="counter-currency font-semibold"
                                        data-target="{{ $totalHonorEkskul }}">Rp 0</span></p>
                            </div>
                            <a href="{{ route('ekskul.index') }}" class="{{ $tombol }}">Kelola ekskul</a>
                        </div>
                        <div class="relative mt-5 h-48">
                            <canvas id="ekskulChart"></canvas>
                        </div>
                        <ul class="mt-4 max-h-56 divide-y divide-gray-100 dark:divide-gray-700 overflow-y-auto pr-1">
                            @forelse ($rekapEkskul as $ekskul)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-800 dark:text-gray-200">{{
                                        $ekskul->nama }}</p>
                                    <p class="text-xs text-gray-500">{{ $ekskul->jumlah_spj }} SPJ, {{
                                        $ekskul->jumlah_pertemuan }} pertemuan</p>
                                </div>
                                <span
                                    class="counter-currency shrink-0 text-sm font-semibold tabular-nums text-gray-900 dark:text-white"
                                    data-target="{{ $ekskul->total_honor }}">Rp 0</span>
                            </li>
                            @empty
                            <li class="py-6 text-center {{ $sub }}">Belum ada SPJ ekskul pada periode ini.</li>
                            @endforelse
                        </ul>
                    </div>
                </section>
            </div>
        </div>

        {{-- SCRIPT JS UNTUK CHART DAN ANIMASI COUNTER CURRENCY --}}
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
            // --- 1. FUNGSI UNTUK ANIMASI COUNTER RUPIAH ---
            const formatRupiah = (number) => {
                return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(number);
            };

            const animateCurrencyCounters = () => {
                const counters = document.querySelectorAll('.counter-currency');
                const duration = 1500; // Durasi animasi dalam ms

                counters.forEach(counter => {
                    const target = +counter.getAttribute('data-target');
                    const startTime = performance.now();

                    const updateCount = (currentTime) => {
                        const elapsed = currentTime - startTime;
                        const progress = Math.min(elapsed / duration, 1);

                        // Easing function (easeOutQuart) agar animasi melambat di akhir
                        const easeOut = 1 - Math.pow(1 - progress, 4);
                        const current = target * easeOut;

                        counter.innerText = formatRupiah(current);

                        if (progress < 1) {
                            requestAnimationFrame(updateCount);
                        } else {
                             counter.innerText = formatRupiah(target); // Pastikan nilai akhir tepat
                        }
                    };
                    requestAnimationFrame(updateCount);
                });
            };

            // Jalankan animasi counter setelah sedikit delay agar halaman stabil
            setTimeout(animateCurrencyCounters, 300);

            // --- 2. KONFIGURASI CHART.JS DENGAN ANIMASI LEBIH HALUS ---
            const ctxRekap = document.getElementById('rekapChart').getContext('2d');
            const rekapLabels = {!! json_encode($rekapLabels) !!};
            const rekapAnggaran = {!! json_encode($rekapAnggaran) !!};
            const rekapRealisasi = {!! json_encode($rekapRealisasi) !!};
            const rekapPersentase = {!! json_encode($rekapPersentase) !!};

            new Chart(ctxRekap, {
                type: 'bar',
                data: {
                    labels: rekapLabels,
                    datasets: [
                        {
                            label: 'Anggaran',
                            data: rekapAnggaran,
                            backgroundColor: 'rgba(59, 130, 246, 0.85)',
                            borderColor: 'transparent',
                            borderRadius: 6,
                            barPercentage: 0.6, categoryPercentage: 0.8
                        },
                        {
                            label: 'Realisasi',
                            data: rekapRealisasi,
                            backgroundColor: 'rgba(16, 185, 129, 0.85)',
                            borderColor: 'transparent',
                            borderRadius: 6,
                            barPercentage: 0.6, categoryPercentage: 0.8
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: 2000, // Memperlambat animasi chart awal (2 detik)
                        easing: 'easeOutQuart' // Efek easing yang halus
                    },
                    interaction: { mode: 'index', intersect: false },
                    indexAxis: 'y',
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: { color: 'rgba(156, 163, 175, 0.2)' },
                            ticks: {
                                color: '#6B7280',
                                callback: function(value) { return 'Rp ' + new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value); }
                            }
                        },
                        y: {
                            grid: { display: false },
                            ticks: {
                                color: '#6B7280',
                                callback: function(value) {
                                    const label = this.getLabelForValue(value);
                                    const max = window.innerWidth < 640 ? 14 : 36;
                                    return label.length > max ? label.substring(0, max) + '...' : label;
                                }
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top', align: 'end',
                            labels: { usePointStyle: true, boxWidth: 8, boxHeight: 8, font: { family: "'Inter', 'sans-serif'", size: 13, weight: '500' } }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(17, 24, 39, 0.95)',
                            titleFont: { family: "'Inter', 'sans-serif'", size: 14, weight: 'bold' },
                            bodyFont: { family: "'Inter', 'sans-serif'", size: 13 },
                            padding: 12, cornerRadius: 8, displayColors: true,
                            callbacks: {
                                title: function(context) { return rekapLabels[context[0].dataIndex]; },
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) label += ': ';
                                    if (context.parsed.x !== null) label += 'Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.x);
                                    if (context.datasetIndex === 1) { let persen = rekapPersentase[context.dataIndex]; label += ' (' + persen + '% Terserap)'; }
                                    return label;
                                }
                            }
                        }
                    }
                }
            });

            const rekKorekCanvas = document.getElementById('rekapKorekChart');
            if (rekKorekCanvas) {
                new Chart(rekKorekCanvas, {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($rekapKorek->pluck('label')->values()) !!},
                        datasets: [
                            {
                                label: 'Anggaran',
                                data: {!! json_encode($rekapKorek->pluck('pagu')->values()) !!},
                                backgroundColor: 'rgba(59, 130, 246, 0.82)',
                                borderRadius: 6,
                                barPercentage: 0.65,
                                categoryPercentage: 0.8
                            },
                            {
                                label: 'Realisasi',
                                data: {!! json_encode($rekapKorek->pluck('total')->values()) !!},
                                backgroundColor: 'rgba(16, 185, 129, 0.82)',
                                borderRadius: 6,
                                barPercentage: 0.65,
                                categoryPercentage: 0.8
                            }
                        ]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: {
                            duration: 1600,
                            easing: 'easeOutQuart'
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return 'Rp ' + new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value);
                                    }
                                }
                            },
                            y: {
                                grid: { display: false },
                                ticks: {
                                    font: { size: 11 },
                                    callback: function(value) {
                                        const label = this.getLabelForValue(value);
                                        return label.length > 36 ? label.substring(0, 36) + '...' : label;
                                    }
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                                align: 'end',
                                labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.x);
                                    }
                                }
                            }
                        }
                    }
                });
            }

            const statusBelanjaCanvas = document.getElementById('statusBelanjaChart');
            if (statusBelanjaCanvas) {
                new Chart(statusBelanjaCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Posted BKU', 'Belum Posted'],
                        datasets: [{
                            data: [
                                {{ (int) $jumlahPostedBelanja }},
                                {{ (int) max(0, $jumlahInputBelanja - $jumlahPostedBelanja) }}
                            ],
                            backgroundColor: ['#10B981', '#CBD5E1'],
                            borderWidth: 0,
                            hoverOffset: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '68%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } }
                            }
                        }
                    }
                });
            }

            const statusPajakCanvas = document.getElementById('statusPajakChart');
            if (statusPajakCanvas) {
                new Chart(statusPajakCanvas, {
                    type: 'bar',
                    data: {
                        labels: ['Diterima', 'Disetor'],
                        datasets: [{
                            data: [
                                {{ (float) $totalPajakDiterima }},
                                {{ (float) $totalPajakDisetor }}
                            ],
                            backgroundColor: ['#3B82F6', '#8B5CF6'],
                            borderRadius: 6,
                            barThickness: 32
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y);
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { grid: { display: false } },
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return 'Rp ' + new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value);
                                    }
                                }
                            }
                        }
                    }
                });
            }

            const suratJenisCanvas = document.getElementById('suratJenisChart');
            if (suratJenisCanvas) {
                new Chart(suratJenisCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: {!! json_encode($suratPerJenis->pluck('jenis')->values()) !!},
                        datasets: [{
                            data: {!! json_encode($suratPerJenis->pluck('jumlah')->values()) !!},
                            backgroundColor: ['#6366F1', '#14B8A6', '#F59E0B', '#EC4899', '#3B82F6', '#94A3B8'],
                            borderWidth: 0,
                            hoverOffset: 5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '62%',
                        plugins: {
                            legend: { display: false }
                        }
                    }
                });
            }

            const ekskulCanvas = document.getElementById('ekskulChart');
            if (ekskulCanvas) {
                new Chart(ekskulCanvas, {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($rekapEkskul->pluck('nama')->values()) !!},
                        datasets: [{
                            label: 'Honor',
                            data: {!! json_encode($rekapEkskul->pluck('total_honor')->values()) !!},
                            backgroundColor: 'rgba(16, 185, 129, 0.82)',
                            borderRadius: 6,
                            barThickness: 24
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y);
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                ticks: {
                                    callback: function(value) {
                                        const label = this.getLabelForValue(value);
                                        return label.length > 12 ? label.substring(0, 12) + '...' : label;
                                    }
                                }
                            },
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return 'Rp ' + new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value);
                                    }
                                }
                            }
                        }
                    }
                });
            }
        });
        </script>
</x-app-layout>