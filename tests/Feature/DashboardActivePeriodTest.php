<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\Korek;
use App\Models\Rekanan;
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

        $this->actingAs($bendahara)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sumber Dana: BOS')
            ->assertSee('Tahun Anggaran: 2026')
            ->assertSee('Triwulan Aktif:')
            ->assertSee('TW 3')
            ->assertSee('Anggaran Aktif')
            ->assertSee('Realisasi Belanja')
            ->assertSee('data-target="110000"', false)
            ->assertSee('data-target="15000"', false)
            ->assertSee('Status Belanja')
            ->assertSee('Sudah Posted BKU')
            ->assertSee('Status Pajak')
            ->assertSee('Rekap Per Rekanan')
            ->assertSee('Rekanan Uji')
            ->assertDontSee('Anggaran BOP');
    }
}
