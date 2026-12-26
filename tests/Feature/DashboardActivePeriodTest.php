<?php

namespace Tests\Feature;

use App\Models\Anggaran;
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

        Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS Reguler',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);

        $this->actingAs($bendahara)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sumber Dana: BOS')
            ->assertSee('Tahun Anggaran: 2026')
            ->assertSee('Triwulan Aktif:')
            ->assertSee('TW 3');
    }
}
