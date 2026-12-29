<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Kegiatan;
use App\Models\Rkas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ArkasActivitySelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_components_are_shown_only_after_selecting_a_kegiatan(): void
    {
        $user = User::factory()->create(['sekolah_id' => 17]);
        $user->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));
        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS 2026',
            'nama_anggaran' => 'BOS Reguler 2026',
            'is_aktif' => true,
            'sekolah_id' => 17,
        ]);
        Kegiatan::create(['idbl' => 'KEG-1', 'namagiat' => 'Kegiatan Pertama']);
        Kegiatan::create(['idbl' => 'KEG-2', 'namagiat' => 'Kegiatan Kedua']);
        Rkas::create([
            'idblrinci' => 'RKAS-1',
            'idbl' => 'KEG-1',
            'anggaran_id' => $anggaran->id,
            'namakomponen' => 'Komponen Kegiatan Pertama',
        ]);
        Rkas::create([
            'idblrinci' => 'RKAS-2',
            'idbl' => 'KEG-2',
            'anggaran_id' => $anggaran->id,
            'namakomponen' => 'Komponen Kegiatan Kedua',
        ]);

        $this->actingAs($user)
            ->get(route('arkas.index'))
            ->assertOk()
            ->assertSee('Pilih kegiatan terlebih dahulu')
            ->assertSee('Kegiatan Pertama')
            ->assertSee('Kegiatan Kedua')
            ->assertDontSee('Komponen Kegiatan Pertama')
            ->assertDontSee('Komponen Kegiatan Kedua');

        $this->get(route('arkas.index', ['kegiatan_id' => 'KEG-1']))
            ->assertOk()
            ->assertSee('Komponen Kegiatan Pertama')
            ->assertDontSee('Komponen Kegiatan Kedua');
    }

    public function test_activity_selection_cannot_show_components_from_another_budget(): void
    {
        $user = User::factory()->create(['sekolah_id' => 17]);
        $user->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));
        $anggaranAktif = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS 2026',
            'nama_anggaran' => 'BOS Reguler 2026',
            'is_aktif' => true,
            'sekolah_id' => 17,
        ]);
        $anggaranLain = Anggaran::create([
            'tahun' => '2025',
            'singkatan' => 'BOS 2025',
            'nama_anggaran' => 'BOS Reguler 2025',
            'is_aktif' => false,
            'sekolah_id' => 17,
        ]);
        Kegiatan::create(['idbl' => 'KEG-AKTIF', 'namagiat' => 'Kegiatan Aktif']);
        Kegiatan::create(['idbl' => 'KEG-LAMA', 'namagiat' => 'Kegiatan Lama']);
        Rkas::create([
            'idblrinci' => 'RKAS-AKTIF',
            'idbl' => 'KEG-AKTIF',
            'anggaran_id' => $anggaranAktif->id,
            'namakomponen' => 'Komponen Aktif',
        ]);
        Rkas::create([
            'idblrinci' => 'RKAS-LAMA',
            'idbl' => 'KEG-LAMA',
            'anggaran_id' => $anggaranLain->id,
            'namakomponen' => 'Komponen Lama',
        ]);

        $this->actingAs($user)
            ->get(route('arkas.index', ['kegiatan_id' => 'KEG-LAMA']))
            ->assertNotFound();
    }
}
