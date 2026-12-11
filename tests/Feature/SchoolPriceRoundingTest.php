<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\User;
use App\Services\SchoolPriceRoundingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SchoolPriceRoundingTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_repairs_a_missing_index_after_partial_table_creation(): void
    {
        DB::statement('DROP INDEX rounding_range_parent_min_idx');

        $migration = require database_path('migrations/2026_12_11_000001_create_school_price_roundings_tables.php');
        $migration->up();

        $this->assertTrue(Schema::hasIndex('school_price_rounding_ranges', 'rounding_range_parent_min_idx'));
    }

    public function test_budget_type_override_precedes_shared_rules_and_other_years_use_defaults(): void
    {
        $user = User::factory()->create();
        $schoolId = DB::table('sekolahs')->insertGetId([
            'nama_sekolah' => 'Sekolah Test',
            'nama_kepala_sekolah' => 'Kepala',
            'nip_kepala_sekolah' => '1',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '2',
            'nama_pengurus_barang' => 'Pengurus',
            'nip_pengurus_barang' => '3',
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $bos2025 = Anggaran::create([
            'sekolah_id' => $schoolId,
            'nama_anggaran' => 'BOS 2025',
            'tahun' => '2025',
            'singkatan' => 'BOS',
        ]);
        $bos2026 = Anggaran::create([
            'sekolah_id' => $schoolId,
            'nama_anggaran' => 'BOS 2026',
            'tahun' => '2026',
            'singkatan' => 'BOS',
        ]);

        $service = new SchoolPriceRoundingService;
        $service->save($schoolId, 2025, '*', [
            'fallback_increment' => 1000,
            'fallback_method' => 'floor',
            'rules' => [],
        ]);
        $service->save($schoolId, 2025, 'BOS', [
            'fallback_increment' => 500,
            'fallback_method' => 'nearest',
            'rules' => [],
        ]);

        $bosRules = $service->forAnggaran($schoolId, $bos2025);
        $otherYearRules = $service->forAnggaran($schoolId, $bos2026);
        [, $otherSchoolId] = $this->createSchoolWithUser();
        $otherSchoolBudget = Anggaran::create([
            'sekolah_id' => $otherSchoolId,
            'nama_anggaran' => 'BOS 2025',
            'tahun' => '2025',
            'singkatan' => 'BOS',
        ]);
        $otherSchoolRules = $service->forAnggaran($otherSchoolId, $otherSchoolBudget);

        $this->assertSame(500, $bosRules['fallback']['increment']);
        $this->assertSame('nearest', $bosRules['fallback']['method']);
        $this->assertSame(10000, $otherYearRules['fallback']['increment']);
        $this->assertSame(10000, $otherSchoolRules['fallback']['increment']);
    }

    public function test_other_budget_types_inherit_the_shared_configuration(): void
    {
        $user = User::factory()->create();
        $schoolId = DB::table('sekolahs')->insertGetId([
            'nama_sekolah' => 'Sekolah Test',
            'nama_kepala_sekolah' => 'Kepala',
            'nip_kepala_sekolah' => '1',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '2',
            'nama_pengurus_barang' => 'Pengurus',
            'nip_pengurus_barang' => '3',
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $bop = Anggaran::create([
            'sekolah_id' => $schoolId,
            'nama_anggaran' => 'BOP 2025',
            'tahun' => '2025',
            'singkatan' => 'BOP',
        ]);

        $service = new SchoolPriceRoundingService;
        $service->save($schoolId, 2025, '*', [
            'fallback_increment' => 2500,
            'fallback_method' => 'ceil',
            'rules' => [],
        ]);

        $configuration = $service->forAnggaran($schoolId, $bop);

        $this->assertSame(2500, $configuration['fallback']['increment']);
        $this->assertSame('ceil', $configuration['fallback']['method']);
    }

    public function test_school_admin_can_save_rounding_settings_and_overlapping_ranges_are_rejected(): void
    {
        [$user, $schoolId] = $this->createSchoolWithUser();
        $user->givePermissionTo(Permission::findOrCreate('kelola-anggaran', 'web'));
        Anggaran::create([
            'sekolah_id' => $schoolId,
            'nama_anggaran' => 'BOS 2025',
            'tahun' => '2025',
            'singkatan' => 'BOS',
        ]);

        $this->actingAs($user)
            ->get(route('sekolah.pembulatan'))
            ->assertOk()
            ->assertSee('Aturan Pembulatan Harga')
            ->assertSee('Pratinjau pembulatan');

        $payload = [
            'tahun' => 2025,
            'anggaran_type' => '*',
            'fallback_increment' => 10000,
            'fallback_method' => 'floor',
            'rules' => [
                ['min_price' => 0, 'max_price' => 1000, 'increment' => 100, 'method' => 'floor'],
                ['min_price' => 1000, 'max_price' => null, 'increment' => 1000, 'method' => 'nearest'],
            ],
        ];

        $this->actingAs($user)
            ->put(route('sekolah.pembulatan.update'), $payload)
            ->assertSessionHasErrors('rules.1.min_price');

        $payload['rules'][1]['min_price'] = 1001;

        $this->actingAs($user)
            ->put(route('sekolah.pembulatan.update'), $payload)
            ->assertRedirect(route('sekolah.pembulatan', ['tahun' => 2025, 'jenis' => '*']));

        $this->assertDatabaseHas('school_price_roundings', [
            'sekolah_id' => $schoolId,
            'tahun' => 2025,
            'anggaran_type' => '*',
        ]);
        $this->assertDatabaseCount('school_price_rounding_ranges', 2);
    }

    public function test_school_settings_page_shows_the_rounding_action_and_sections(): void
    {
        [$user] = $this->createSchoolWithUser();
        $user->givePermissionTo(Permission::findOrCreate('kelola-anggaran', 'web'));

        $this->actingAs($user)
            ->get(route('sekolah.index'))
            ->assertOk()
            ->assertSee('Atur Pembulatan Harga')
            ->assertSee('Identitas Sekolah')
            ->assertSee('Pengaturan Anggaran dan Surat')
            ->assertSee('Simpan Pengaturan');
    }

    private function createSchoolWithUser(): array
    {
        $user = User::factory()->create();
        $schoolId = DB::table('sekolahs')->insertGetId([
            'nama_sekolah' => 'Sekolah Test',
            'nama_kepala_sekolah' => 'Kepala',
            'nip_kepala_sekolah' => '1',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '2',
            'nama_pengurus_barang' => 'Pengurus',
            'nip_pengurus_barang' => '3',
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user->forceFill(['sekolah_id' => $schoolId])->save();

        return [$user, $schoolId];
    }
}
