<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BelanjaCreateActivitiesTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_only_lists_activities_with_positive_components_in_the_active_quarter(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::create([
            'name' => 'input-belanja',
            'guard_name' => 'web',
        ]));
        $sekolah = Sekolah::create([
            'user_id' => $user->id,
            'nama_sekolah' => 'Sekolah Test',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 1,
        ]);
        $user->update(['sekolah_id' => $sekolah->id]);

        $anggaran = Anggaran::create([
            'sekolah_id' => $sekolah->id,
            'nama_anggaran' => 'BOS 2026',
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'is_aktif' => true,
        ]);

        $this->createActivityComponent($anggaran, 'ACTIVE', 'RINCI-ACTIVE', 'Aktivitas Aktif');
        $this->createActivityComponent(
            $anggaran,
            'OTHER-QUARTER',
            'RINCI-OTHER-QUARTER',
            'Aktivitas Triwulan Lain',
            4,
            1000
        );
        $this->createActivityComponent(
            $anggaran,
            'ZERO-NOMINAL',
            'RINCI-ZERO-NOMINAL',
            'Aktivitas Tanpa Pagu',
            1,
            0
        );
        $this->createActivityComponent(
            $anggaran,
            'NO-COMPONENT',
            'RINCI-NO-COMPONENT',
            'Aktivitas Tanpa Komponen',
            null
        );

        $this->actingAs($user)
            ->get(route('belanja.create'))
            ->assertOk()
            ->assertSee('Aktivitas Aktif')
            ->assertDontSee('Aktivitas Triwulan Lain')
            ->assertDontSee('Aktivitas Tanpa Pagu')
            ->assertDontSee('Aktivitas Tanpa Komponen');
    }

    private function createActivityComponent(
        Anggaran $anggaran,
        string $activityId,
        string $componentId,
        string $activityName,
        ?int $month = 1,
        float $amount = 1000
    ): void {
        DB::table('kegiatans')->insert([
            'idbl' => $activityId,
            'namagiat' => $activityName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('rkas')->insert([
            'idblrinci' => $componentId,
            'idbl' => $activityId,
            'giatsubteks' => $activityName,
            'anggaran_id' => $anggaran->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($month === null) {
            return;
        }

        $akbId = DB::table('akbs')->insertGetId([
            'idblrinci' => $componentId,
            'anggaran_id' => $anggaran->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('akb_rincis')->insert([
            'akb_id' => $akbId,
            'idblrinci' => $componentId,
            'bulan' => $month,
            'nominal' => $amount,
            'volume' => 1,
            'anggaran_id' => $anggaran->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
