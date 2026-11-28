<?php

namespace Tests\Feature;

use App\Models\KomponenManual;
use App\Models\Korek;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
            'singkat' => 'B. Pegawai',
        ]);
        $rekeningDua = Korek::create([
            'kode' => '5.1.02',
            'uraian_singkat' => 'Belanja Barang',
            'singkat' => 'B. Barang',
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
            ->assertSee('B. Pegawai')
            ->assertDontSee('Belanja Pegawai')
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
            'search' => 'Terpilih 26',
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

    public function test_component_import_accepts_both_supported_json_shapes(): void
    {
        $user = User::factory()->create(['sekolah_id' => 101]);
        $user->givePermissionTo(Permission::create([
            'name' => 'kelola-anggaran',
            'guard_name' => 'web',
        ]));

        $rekeningExport = Korek::create([
            'kode' => '5.1.02.01.01.0012',
            'uraian_singkat' => 'Belanja Bahan-Bahan Lainnya',
        ]);
        $rekeningLegacy = Korek::create([
            'kode' => '5.1.02.01.01.0013',
            'uraian_singkat' => 'Belanja Barang Lainnya',
        ]);

        $exportJson = [
            'tahun' => 2027,
            'total_rekening' => 1,
            'total_komponen' => 1,
            'data' => [[
                'idakun' => '4784',
                'rekening' => "5.1.02.01.01.0012\u{00A0}Belanja Bahan-Bahan Lainnya",
                'jumlah_komponen' => 1,
                'komponen' => [[
                    'idkomponen' => 'EXPORT-1',
                    'namakomponen' => 'Pasir',
                    'spek' => 'Abu Batu',
                    'satuan' => 'M3',
                    'harga' => '261100',
                ]],
            ]],
        ];
        $legacyJson = [[
            'kode_rekening' => '5.1.02.01.01.0013',
            'uraian_rekening' => 'Belanja Barang Lainnya',
            'daftar_komponen' => [[
                'id_komponen' => 'LEGACY-1',
                'nama' => 'Paku',
                'spesifikasi' => 'Ukuran 5 cm',
                'satuan' => 'KG',
                'harga' => '12000',
            ]],
        ]];

        $this->actingAs($user)
            ->post(route('rencana.komponen.import.store'), [
                'file_json' => [
                    UploadedFile::fake()->createWithContent('export.json', json_encode($exportJson, JSON_UNESCAPED_UNICODE)),
                    UploadedFile::fake()->createWithContent('legacy.json', json_encode($legacyJson)),
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('komponen_manuals', [
            'school_id' => 101,
            'korek_id' => $rekeningExport->id,
            'id_komponen' => 'EXPORT-1',
            'nama' => 'Pasir',
            'spesifikasi' => 'Abu Batu',
            'satuan' => 'M3',
        ]);
        $this->assertDatabaseHas('komponen_manuals', [
            'school_id' => 101,
            'korek_id' => $rekeningLegacy->id,
            'id_komponen' => 'LEGACY-1',
            'nama' => 'Paku',
            'spesifikasi' => 'Ukuran 5 cm',
            'satuan' => 'KG',
        ]);
    }
}
