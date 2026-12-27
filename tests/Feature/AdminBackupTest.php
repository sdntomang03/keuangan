<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_backup_page(): void
    {
        $admin = $this->createAdmin();
        Anggaran::create([
            'sekolah_id' => $admin->sekolah_id,
            'tahun' => 2027,
            'nama_anggaran' => 'BOS 2027',
            'singkatan' => 'BOS',
            'is_aktif' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.backup.index'))
            ->assertOk();
    }

    public function test_admin_can_download_backup_archive(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.backup.download'), [
                'tahun' => 2027,
                'periode' => 'triwulan_4',
                'modules' => ['persuratan', 'ekskul'],
            ])
            ->assertOk();
    }

    public function test_admin_can_create_database_backup(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.backup.database'))
            ->assertOk();
    }

    public function test_admin_can_open_backup_json_results_page(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.backup.results'))
            ->assertOk()
            ->assertSee('Hasil Backup JSON');
    }

    private function createAdmin(): User
    {
        $owner = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $owner->id,
            'nama_sekolah' => 'Sekolah Uji',
            'nama_kepala_sekolah' => 'Kepala Uji',
            'nip_kepala_sekolah' => '1',
            'nama_bendahara' => 'Bendahara Uji',
            'nip_bendahara' => '2',
            'nama_pengurus_barang' => 'Pengurus Uji',
            'nip_pengurus_barang' => '3',
        ]);
        $admin = User::factory()->create(['sekolah_id' => $sekolah->id]);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        return $admin;
    }
}
