<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\Bku;
use App\Models\Pajak;
use App\Models\DasarPajak;
use App\Models\Akb;
use App\Models\AkbRinci;
use App\Models\Korek;
use App\Models\Rekanan;
use App\Models\Rkas;
use App\Models\RefEkskul;
use App\Models\SpjEkskul;
use App\Models\Surat;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DashboardActivePeriodTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_dashboard_shows_active_fund_year_and_quarter(): void
    {
        $owner = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $owner->id,
            'nama_sekolah' => 'SDN Bendahara',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara Uji',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 3,
        ]);
        $bendahara = User::factory()->create(['sekolah_id' => $sekolah->id]);
        $bendahara->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));

        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS Reguler',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);
        Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOP',
            'nama_anggaran' => 'BOP Reguler',
            'is_aktif' => false,
            'sekolah_id' => $sekolah->id,
        ]);
        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Rekanan Uji',
        ]);
        $korek = Korek::create([
            'kode' => '5.1.02.05',
            'singkat' => 'BARANG',
            'ket' => 'Belanja Barang',
        ]);
        Rkas::create([
            'idblrinci' => 'RKAS-BARANG-UJI',
            'idbl' => 'KEGIATAN-UJI',
            'kodeakun' => (string) $korek->id,
            'namaakun' => 'Belanja Barang',
            'totalharga' => 200000,
            'anggaran_id' => $anggaran->id,
        ]);
        $akb = Akb::create([
            'idblrinci' => 'RKAS-BARANG-UJI',
            'totalrincian' => 120000,
            'totalakb' => 120000,
            'anggaran_id' => $anggaran->id,
        ]);
        foreach ([7, 8, 9] as $bulan) {
            AkbRinci::create([
                'akb_id' => $akb->id,
                'idblrinci' => 'RKAS-BARANG-UJI',
                'bulan' => $bulan,
                'nominal' => 40000,
                'volume' => 1,
                'anggaran_id' => $anggaran->id,
            ]);
        }
        Belanja::create([
            'user_id' => $bendahara->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-09-15',
            'no_bukti' => 'BUKTI-AKTIF',
            'uraian' => 'Belanja aktif',
            'subtotal' => 100000,
            'ppn' => 10000,
            'pph' => 5000,
            'transfer' => 95000,
            'kodeakun' => $korek->id,
            'anggaran_id' => $anggaran->id,
            'tw' => 3,
            'status' => Belanja::STATUS_POSTED,
        ]);
        $belanjaPosted = Belanja::where('no_bukti', 'BUKTI-AKTIF')->first();
        $dasarPajak = DasarPajak::create([
            'nama_pajak' => 'PPH 21',
            'singkat' => 'PPh',
            'persen' => 5,
        ]);
        Pajak::create([
            'belanja_id' => $belanjaPosted->id,
            'dasar_pajak_id' => $dasarPajak->id,
            'nominal' => 5000,
            'is_terima' => true,
            'is_setor' => false,
        ]);

        Surat::create([
            'sekolah_id' => $sekolah->id,
            'belanja_id' => $belanjaPosted->id,
            'triwulan' => 3,
            'jenis_surat' => 'SP',
            'nomor_surat' => '001/SP',
            'tanggal_surat' => '2026-09-10',
        ]);
        $refEkskul = RefEkskul::create([
            'nama' => 'Pramuka',
            'rekanan_id' => $rekanan->id,
            'sekolah_id' => $sekolah->id,
        ]);
        SpjEkskul::create([
            'belanja_id' => $belanjaPosted->id,
            'rekanan_id' => $rekanan->id,
            'ref_ekskul_id' => $refEkskul->id,
            'tw' => 3,
            'jumlah_pertemuan' => 4,
            'honor' => 25000,
            'total_honor' => 100000,
            'pph_persen' => 0,
            'pph_nominal' => 0,
            'total_netto' => 100000,
        ]);
        Bku::create([
            'anggaran_id' => $anggaran->id,
            'no_urut' => 1,
            'tanggal' => '2026-07-01',
            'no_bukti' => 'BUKU-KAS-1',
            'uraian' => 'Penerimaan dana',
            'debit' => 500000,
            'kredit' => 0,
            'belanja_id' => null,
            'pajak_id' => null,
            'user_id' => $bendahara->id,
            'tw' => 3,
        ]);
        Bku::create([
            'anggaran_id' => $anggaran->id,
            'no_urut' => 2,
            'tanggal' => '2026-09-15',
            'no_bukti' => 'BUKU-KAS-2',
            'uraian' => 'Pembelanjaan',
            'debit' => 0,
            'kredit' => 150000,
            'belanja_id' => $belanjaPosted->id,
            'pajak_id' => null,
            'user_id' => $bendahara->id,
            'tw' => 3,
        ]);

        $this->actingAs($bendahara)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sumber dana BOS')
            ->assertSee('tahun anggaran 2026')
            ->assertSee('Anggaran Aktif · 2026')
            ->assertSee('TW 3')
            ->assertSee('Anggaran Aktif')
            ->assertSee('Realisasi per kegiatan')
            ->assertSee('Realisasi per kode rekening')
            ->assertSee('BARANG')
            ->assertSee('data-target="120000"', false)
            ->assertSee('label: \'Anggaran\'', false)
            ->assertSee('Saldo BKU')
            ->assertSee('data-target="350000"', false)
            ->assertSee('Realisasi belanja BKU (TW 3)')
            ->assertSee('*Berdasarkan realisasi yang sudah diposted di BKU.')
            ->assertSee('data-target="110000"', false)
            ->assertSee('data-target="15000"', false)
            ->assertSee('Status belanja')
            ->assertSee('posted')
            ->assertSee('Status pajak')
            ->assertSee('Pajak belum seimbang')
            ->assertSee('Rekap per rekanan')
            ->assertSee('Rekanan Uji')
            ->assertSee('Persuratan SPJ')
            ->assertSee('1 surat')
            ->assertSee('SPJ ekskul')
            ->assertSee('1 SPJ')
            ->assertSee('Pramuka')
            ->assertSee('Sistem Informasi Keuangan Instansi')
            ->assertSee('Dokumentasi')
            ->assertSee('Kebijakan Privasi')
            ->assertDontSee('Anggaran BOP');

        $this->get(route('dashboard', ['tw' => 'tahun']))
            ->assertOk()
            ->assertSee('Tahunan (semua)')
            ->assertSee('data-target="200000"', false);
    }
}
