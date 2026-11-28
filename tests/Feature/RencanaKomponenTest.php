<?php

namespace Tests\Feature;

use App\Models\KomponenManual;
use App\Models\Korek;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RencanaKomponenTest extends TestCase
{
    use RefreshDatabase;

    public function test_component_page_filters_by_account_code_and_school(): void
    {
        $user = User::factory()->create(['sekolah_id' => 101]);
        $user->givePermissionTo(Permission::create([
            'name' => 'view-anggaran',
            'guard_name' => 'web',
        ]));

        $rekeningSatu = Korek::create([
            'kode' => '5.1.01',
            'uraian_singkat' => 'Belanja Pegawai',
        ]);
        $rekeningDua = Korek::create([
            'kode' => '5.1.02',
            'uraian_singkat' => 'Belanja Barang',
        ]);

        foreach (range(1, 26) as $number) {
            KomponenManual::create([
                'school_id' => 101,
                'korek_id' => $rekeningSatu->id,
                'id_komponen' => 'KOMP-'.$number,
                'nama' => sprintf('Komponen Terpilih %02d', $number),
                'harga' => 10000,
            ]);
        }
        KomponenManual::create([
            'school_id' => 101,
            'korek_id' => $rekeningDua->id,
            'id_komponen' => 'KOMP-REKENING-2',
            'nama' => 'Komponen Rekening Lain',
            'harga' => 20000,
        ]);
        KomponenManual::create([
            'school_id' => 202,
            'korek_id' => $rekeningSatu->id,
            'id_komponen' => 'KOMP-3',
            'nama' => 'Komponen Sekolah Lain',
            'harga' => 30000,
        ]);

        $this->actingAs($user)
            ->get(route('rencana.komponen', ['kode_rekening' => '5.1.01']))
            ->assertOk()
            ->assertSee('Komponen Terpilih 01')
            ->assertDontSee('Komponen Terpilih 26')
            ->assertDontSee('Komponen Rekening Lain')
            ->assertDontSee('Komponen Sekolah Lain');

        $this->get(route('rencana.komponen', [
            'kode_rekening' => '5.1.01',
            'per_page' => '25',
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSee('Komponen Terpilih 26')
            ->assertDontSee('Komponen Terpilih 01');

        $this->get(route('rencana.komponen', [
            'kode_rekening' => '5.1.01',
            'per_page' => 'all',
        ]))
            ->assertOk()
            ->assertSee('Komponen Terpilih 26')
            ->assertDontSee('Komponen Rekening Lain')
            ->assertDontSee('Komponen Sekolah Lain');

        $this->get(route('rencana.dashboard'))
            ->assertOk()
            ->assertSee(route('rencana.komponen'), false)
            ->assertSee(route('rencana.laporan.index'), false)
            ->assertSee(route('rencana.kegiatan.index'), false);
    }
}
