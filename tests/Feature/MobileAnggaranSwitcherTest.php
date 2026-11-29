<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MobileAnggaranSwitcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_sidebar_has_anggaran_and_triwulan_switchers(): void
    {
        $owner = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $owner->id,
            'nama_sekolah' => 'SDN Uji',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 2,
        ]);
        $user = User::factory()->create(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));

        $bos = Anggaran::create([
            'sekolah_id' => $sekolah->id,
            'tahun' => 2026,
            'singkatan' => 'bos',
            'nama_anggaran' => 'BOS Reguler',
            'is_aktif' => true,
        ]);
        Anggaran::create([
            'sekolah_id' => $sekolah->id,
            'tahun' => 2026,
            'singkatan' => 'bop',
            'nama_anggaran' => 'BOP Reguler',
            'is_aktif' => false,
        ]);
        $sekolah->update(['anggaran_id_aktif' => $bos->id]);

        $this->actingAs($user)
            ->get(route('rkas.index'))
            ->assertOk()
            ->assertSee('sm:hidden')
            ->assertSee('Anggaran Aktif')
            ->assertSee('BOP')
            ->assertSee('Periode Aktif')
            ->assertSee('Tahunan (Semua TW)')
            ->assertSee('name="tw"', false)
            ->assertSee(route('anggaran.switch'))
            ->assertSee(route('anggaran.switch-tw'));

        $this->post(route('anggaran.switch-tw'), ['tw' => '3'])
            ->assertRedirect();
        $this->assertDatabaseHas('sekolahs', [
            'id' => $sekolah->id,
            'triwulan_aktif' => 3,
        ]);

        $this->post(route('anggaran.switch'), [
            'singkatan' => 'bop',
            'tahun' => 2026,
        ])->assertRedirect();
        $this->assertDatabaseHas('anggarans', [
            'id' => $bos->id,
            'is_aktif' => false,
        ]);
        $this->assertDatabaseHas('anggarans', [
            'sekolah_id' => $sekolah->id,
            'tahun' => 2026,
            'singkatan' => 'bop',
            'is_aktif' => true,
        ]);
    }
}
