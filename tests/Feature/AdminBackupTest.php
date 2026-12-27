<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\BelanjaFoto;
use App\Models\Rekanan;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
                'sekolah_id' => $admin->sekolah_id,
                'modules' => ['belanja', 'persuratan', 'ekskul'],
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

    public function test_admin_can_download_spj_photos_for_selected_school_and_quarter(): void
    {
        $admin = $this->createAdmin();
        $anggaran = Anggaran::create([
            'sekolah_id' => $admin->sekolah_id,
            'tahun' => 2027,
            'nama_anggaran' => 'BOS 2027',
            'singkatan' => 'BOS',
            'is_aktif' => true,
        ]);
        $rekanan = Rekanan::create([
            'sekolah_id' => $admin->sekolah_id,
            'nama_rekanan' => 'Rekanan Uji',
        ]);
        $belanja = Belanja::create([
            'user_id' => $admin->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2027-10-10',
            'no_bukti' => 'PHOTO-1',
            'uraian' => 'Belanja foto uji',
            'subtotal' => 100000,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 100000,
            'anggaran_id' => $anggaran->id,
            'tw' => 4,
            'status' => Belanja::STATUS_POSTED,
        ]);
        Storage::fake('public');
        Storage::disk('public')->put('dokumentasi/foto-uji.jpg', 'foto');
        BelanjaFoto::create([
            'belanja_id' => $belanja->id,
            'path' => 'dokumentasi/foto-uji.jpg',
            'tanggal' => '2027-10-10',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.backup.photos'), [
                'tahun' => 2027,
                'periode' => 'triwulan_4',
                'sekolah_id' => $admin->sekolah_id,
            ])
            ->assertOk();
    }

    public function test_admin_can_import_backup_json_and_view_friendly_table(): void
    {
        $admin = $this->createAdmin();
        $json = [
            'module' => 'belanja',
            'tahun' => 2027,
            'periode' => 'setahun',
            'data' => [[
                'tanggal' => '2027-01-10',
                'no_bukti' => 'BUKTI-1',
                'uraian' => 'Belanja uji',
                'subtotal' => 100000,
                'ppn' => 0,
                'transfer' => 100000,
                'status' => 'posted',
            ]],
        ];

        $this->actingAs($admin)
            ->post(route('admin.backup.results.import'), [
                'file_json' => UploadedFile::fake()->createWithContent('belanja.json', json_encode($json)),
            ])
            ->assertRedirect(route('admin.backup.results'));

        $this->get(route('admin.backup.results'))
            ->assertOk()
            ->assertSee('Data Belanja')
            ->assertSee('Belanja uji')
            ->assertSee('Detail');
    }

    public function test_imported_backup_lookup_values_come_from_json(): void
    {
        $admin = $this->createAdmin();
        $json = [
            'module' => 'belanja',
            'tahun' => 2027,
            'periode' => 'setahun',
            'data' => [[
                'tanggal' => '2027-01-10',
                'no_bukti' => 'BUKTI-JSON',
                'uraian' => 'Belanja dari JSON',
                'anggaran' => ['singkatan' => 'BOS JSON'],
                'rekanan' => ['nama_rekanan' => 'CV Dari JSON'],
                'rincian_komponen' => [['nama_komponen' => 'Komponen Dari JSON']],
                'pajaks' => [[
                    'nominal' => 12345,
                    'master_pajak' => ['nama_pajak' => 'Pajak Dari JSON'],
                ]],
            ]],
        ];

        $this->actingAs($admin)
            ->post(route('admin.backup.results.import'), [
                'file_json' => UploadedFile::fake()->createWithContent('belanja.json', json_encode($json)),
            ])
            ->assertRedirect(route('admin.backup.results'));

        $this->get(route('admin.backup.results'))
            ->assertOk()
            ->assertSee('CV Dari JSON')
            ->assertSee('Pajak Dari JSON')
            ->assertSee('Komponen Dari JSON');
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
