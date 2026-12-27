<?php

namespace Tests\Feature;

use App\Models\KomponenManual;
use App\Models\Korek;
use App\Models\Program;
use App\Models\SubProgram;
use App\Models\SumberDanaManual;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RencanaKomponenTest extends TestCase
{
    use RefreshDatabase;

    public function test_planning_dashboard_sets_active_year_and_new_activities_use_any_fund_in_that_year(): void
    {
        $user = User::factory()->create(['sekolah_id' => 101]);
        $user->givePermissionTo([
            Permission::findOrCreate('view-anggaran', 'web'),
            Permission::findOrCreate('kelola-anggaran', 'web'),
        ]);
        $sumberDanaAktif = SumberDanaManual::create([
            'school_id' => 101,
            'kode' => 'BOS-2027',
            'nama' => 'BOS Reguler',
            'tahun' => 2027,
        ]);
        $sumberDanaLain = SumberDanaManual::create([
            'school_id' => 101,
            'kode' => 'BOP-2027',
            'nama' => 'BOP',
            'tahun' => 2027,
        ]);
        SumberDanaManual::create([
            'school_id' => 101,
            'kode' => 'BOS-2026',
            'nama' => 'BOS Reguler',
            'tahun' => 2026,
        ]);
        SumberDanaManual::create([
            'school_id' => 202,
            'kode' => 'BOS-2040',
            'nama' => 'Anggaran Sekolah Lain',
            'tahun' => 2040,
        ]);
        $program = Program::create(['nama_program' => 'Standar Isi']);
        $subProgram = SubProgram::create([
            'program_id' => $program->id,
            'nama_sub_program' => 'Pengembangan Kurikulum',
        ]);

        $this->actingAs($user)
            ->get(route('rencana.dashboard'))
            ->assertOk()
            ->assertSee('Tahun aktif untuk perencanaan')
            ->assertSee('2027')
            ->assertSee('2026')
            ->assertDontSee('2040');

        $this->post(route('rencana.tahun_aktif'), [
            'tahun' => 2040,
        ])->assertSessionHasErrors('tahun');

        $this->post(route('rencana.tahun_aktif'), [
            'tahun' => 2027,
        ])->assertRedirect(route('rencana.dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'tahun_perencanaan_aktif' => 2027,
        ]);
        $this->get(route('rencana.dashboard'))
            ->assertOk()
            ->assertSee('value="2027" selected', false);

        $this->post(route('rencana.kegiatan.store'), [
            'sumber_dana_id' => $sumberDanaLain->id,
            'program_id' => $program->id,
            'sub_program_id' => [$subProgram->id],
        ])->assertRedirect(route('rencana.kegiatan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kegiatan_manuals', [
            'school_id' => 101,
            'sumber_dana_id' => $sumberDanaLain->id,
        ]);

        $this->post(route('rencana.kegiatan.store'), [
            'sumber_dana_id' => SumberDanaManual::where('tahun', 2026)->value('id'),
            'program_id' => $program->id,
            'sub_program_id' => [$subProgram->id],
        ])->assertSessionHasErrors('sumber_dana_id');
        $this->assertDatabaseCount('kegiatan_manuals', 1);
    }

    public function test_activity_list_is_scoped_to_the_active_year_and_school(): void
    {
        $user = User::factory()->create(['sekolah_id' => 101]);
        $user->givePermissionTo([
            Permission::findOrCreate('view-anggaran', 'web'),
            Permission::findOrCreate('kelola-anggaran', 'web'),
        ]);
        $fund2026 = SumberDanaManual::create([
            'school_id' => 101,
            'kode' => 'BOS-2026',
            'nama' => 'BOS 2026',
            'tahun' => 2026,
        ]);
        $fund2027 = SumberDanaManual::create([
            'school_id' => 101,
            'kode' => 'BOS-2027',
            'nama' => 'BOS 2027',
            'tahun' => 2027,
        ]);
        $program = Program::create(['nama_program' => 'Standar Isi']);
        $subProgram = SubProgram::create([
            'program_id' => $program->id,
            'nama_sub_program' => 'Pengembangan Kurikulum',
        ]);

        foreach ([
            [101, $fund2026->id, 'ACTIVITY-2026'],
            [101, $fund2027->id, 'ACTIVITY-2027'],
            [202, $fund2027->id, 'OTHER-SCHOOL'],
        ] as [$schoolId, $fundId, $activityId]) {
            \App\Models\KegiatanManual::create([
                'school_id' => $schoolId,
                'program_id' => $program->id,
                'sub_program_id' => $subProgram->id,
                'sumber_dana_id' => $fundId,
                'id_kegiatan' => $activityId,
            ]);
        }

        $this->actingAs($user)
            ->get(route('rencana.kegiatan.index'))
            ->assertOk()
            ->assertSee('ACTIVITY-2027')
            ->assertDontSee('ACTIVITY-2026')
            ->assertDontSee('OTHER-SCHOOL');

        $this->post(route('rencana.tahun_aktif'), ['tahun' => 2026])
            ->assertRedirect(route('rencana.dashboard'));

        $this->get(route('rencana.kegiatan.index'))
            ->assertOk()
            ->assertSee('ACTIVITY-2026')
            ->assertDontSee('ACTIVITY-2027')
            ->assertDontSee('OTHER-SCHOOL');
    }

    public function test_activity_deletion_cannot_cross_the_active_year_or_school(): void
    {
        $user = User::factory()->create(['sekolah_id' => 101]);
        $user->givePermissionTo([
            Permission::findOrCreate('view-anggaran', 'web'),
            Permission::findOrCreate('kelola-anggaran', 'web'),
        ]);
        $fund2026 = SumberDanaManual::create([
            'school_id' => 101,
            'kode' => 'BOS-2026',
            'nama' => 'BOS 2026',
            'tahun' => 2026,
        ]);
        $fund2027 = SumberDanaManual::create([
            'school_id' => 101,
            'kode' => 'BOS-2027',
            'nama' => 'BOS 2027',
            'tahun' => 2027,
        ]);
        $otherSchoolFund = SumberDanaManual::create([
            'school_id' => 202,
            'kode' => 'BOS-OTHER',
            'nama' => 'BOS Sekolah Lain',
            'tahun' => 2027,
        ]);
        $program = Program::create(['nama_program' => 'Standar Isi']);
        $subProgram = SubProgram::create([
            'program_id' => $program->id,
            'nama_sub_program' => 'Pengembangan Kurikulum',
        ]);
        $activities = [];
        foreach ([
            [101, $fund2026->id, 'ACTIVITY-2026'],
            [101, $fund2027->id, 'ACTIVITY-2027'],
            [202, $otherSchoolFund->id, 'OTHER-SCHOOL'],
        ] as [$schoolId, $fundId, $activityId]) {
            $activities[$activityId] = \App\Models\KegiatanManual::create([
                'school_id' => $schoolId,
                'program_id' => $program->id,
                'sub_program_id' => $subProgram->id,
                'sumber_dana_id' => $fundId,
                'id_kegiatan' => $activityId,
            ]);
        }

        $user->tahun_perencanaan_aktif = 2027;
        $user->save();
        $this->actingAs($user);

        $this->delete(route('rencana.kegiatan.destroy', $activities['ACTIVITY-2026']->id))
            ->assertNotFound();
        $this->delete(route('rencana.kegiatan.destroy', $activities['OTHER-SCHOOL']->id))
            ->assertNotFound();
        $this->assertDatabaseHas('kegiatan_manuals', ['id' => $activities['ACTIVITY-2026']->id]);
        $this->assertDatabaseHas('kegiatan_manuals', ['id' => $activities['OTHER-SCHOOL']->id]);

        $this->delete(route('rencana.kegiatan.destroy', $activities['ACTIVITY-2027']->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('kegiatan_manuals', ['id' => $activities['ACTIVITY-2027']->id]);
    }

    public function test_component_page_shares_components_across_schools_and_filters_by_account_code(): void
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
                'school_id' => 0,
                'korek_id' => $rekeningSatu->id,
                'id_komponen' => 'KOMP-'.$number,
                'nama' => sprintf('Komponen Terpilih %02d', $number),
                'harga' => 10000,
            ]);
        }
        KomponenManual::create([
            'school_id' => 0,
            'korek_id' => $rekeningDua->id,
            'id_komponen' => 'KOMP-REKENING-2',
            'nama' => 'Komponen Rekening Lain',
            'harga' => 20000,
        ]);
        KomponenManual::create([
            'school_id' => 0,
            'korek_id' => $rekeningSatu->id,
            'id_komponen' => 'KOMP-SEKOLAH-LAIN',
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
            ->assertSee('Komponen Sekolah Lain')
            ->assertDontSee('Komponen Rekening Lain')
            ->assertSee('Download JSON Korek')
            ->assertSee(route('rencana.komponen.download_json'), false)
            ->assertDontSee('Import Komponen');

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
            ->assertSee('Komponen Sekolah Lain')
            ->assertDontSee('Komponen Rekening Lain');

        $this->get(route('rencana.dashboard'))
            ->assertOk()
            ->assertSee(route('rencana.komponen'), false)
            ->assertSee(route('rencana.laporan.index'), false)
            ->assertSee(route('rencana.kegiatan.index'), false);

        $this->getJson(route('rencana.api.komponen_by_korek', ['korek_id' => $rekeningSatu->id]))
            ->assertOk()
            ->assertJsonCount(27)
            ->assertJsonMissing(['nama' => 'Komponen Rekening Lain']);
    }

    public function test_component_json_download_contains_all_components_for_the_selected_account_and_active_years(): void
    {
        $user = User::factory()->create([
            'sekolah_id' => 101,
            'tahun_perencanaan_aktif' => 2027,
        ]);
        $user->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));
        $rekeningDipilih = Korek::create([
            'kode' => '5.1.01',
            'uraian_singkat' => 'Belanja Pegawai',
        ]);
        $rekeningLain = Korek::create([
            'kode' => '5.1.02',
            'uraian_singkat' => 'Belanja Barang',
        ]);

        foreach ([
            [$rekeningDipilih, 'KOMP-LEGACY', 0, 'Komponen Semua Tahun'],
            [$rekeningDipilih, 'KOMP-2027', 2027, 'Komponen Tahun Aktif'],
            [$rekeningDipilih, 'KOMP-2026', 2026, 'Komponen Tahun Lain'],
            [$rekeningLain, 'KOMP-LAIN', 2027, 'Komponen Rekening Lain'],
        ] as [$rekening, $id, $tahun, $nama]) {
            KomponenManual::create([
                'school_id' => 0,
                'korek_id' => $rekening->id,
                'id_komponen' => $id,
                'tahun' => $tahun,
                'nama' => $nama,
                'spesifikasi' => 'Spesifikasi '.$nama,
                'satuan' => 'Unit',
                'harga' => 12500,
            ]);
        }

        $response = $this->actingAs($user)
            ->get(route('rencana.komponen.download_json', ['kode_rekening' => $rekeningDipilih->kode]))
            ->assertOk()
            ->assertHeader('content-type', 'application/json; charset=utf-8')
            ->assertHeader('content-disposition', 'attachment; filename=komponen-5.1.01.json');

        $payload = json_decode($response->streamedContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(2027, $payload['tahun']);
        $this->assertCount(2, $payload['data']);
        $komponenTerekspor = collect($payload['data'])
            ->flatMap(fn ($rekening) => $rekening['daftar_komponen'])
            ->keyBy('id_komponen');
        $this->assertEqualsCanonicalizing(['KOMP-LEGACY', 'KOMP-2027'], $komponenTerekspor->keys()->all());
        $this->assertSame('Spesifikasi Komponen Tahun Aktif', $komponenTerekspor['KOMP-2027']['spesifikasi']);
        $this->assertEquals(12500, $komponenTerekspor['KOMP-2027']['harga']);
    }

    public function test_component_submission_is_rejected_when_account_code_does_not_match(): void
    {
        $user = User::factory()->create(['sekolah_id' => 101]);
        $user->givePermissionTo(Permission::findOrCreate('kelola-anggaran', 'web'));
        $rekeningKomponen = Korek::create([
            'kode' => '5.1.01',
            'uraian_singkat' => 'Belanja Pegawai',
            'singkat' => 'B. Pegawai',
        ]);
        $rekeningDipilih = Korek::create([
            'kode' => '5.1.02',
            'uraian_singkat' => 'Belanja Barang',
            'singkat' => 'B. Barang',
        ]);
        $komponen = KomponenManual::create([
            'school_id' => 0,
            'korek_id' => $rekeningKomponen->id,
            'id_komponen' => 'KOMP-1',
            'nama' => 'Komponen rekening pegawai',
            'harga' => 10000,
        ]);
        $program = Program::create(['nama_program' => 'Standar Isi']);
        $subProgram = SubProgram::create([
            'program_id' => $program->id,
            'nama_sub_program' => 'Pengembangan Kurikulum',
        ]);
        $uraian = \App\Models\UraianKegiatan::create([
            'sub_program_id' => $subProgram->id,
            'nama_uraian' => 'Uraian',
        ]);

        $this->actingAs($user)
            ->post(route('rencana.kegiatan.store_komponen', 123), [
                'uraian_id' => $uraian->id,
                'nama_rincian' => 'Rincian',
                'rincian' => [[
                    'komponen_manual_id' => $komponen->id,
                    'korek_id' => $rekeningDipilih->id,
                    'nama_komponen' => $komponen->nama,
                    'harga_satuan' => 10000,
                    'volume' => 1,
                    'keterangan' => 'Keterangan',
                ]],
            ])
            ->assertSessionHasErrors('rincian.0.korek_id');

        $this->assertDatabaseCount('rkas_manuals', 0);
    }

    public function test_saved_components_are_grouped_by_keterangan_then_account_code(): void
    {
        $this->assertFalse(Schema::hasColumn('komponen_manuals', 'keterangan'));

        $user = User::factory()->create([
            'sekolah_id' => 101,
            'tahun_perencanaan_aktif' => 2027,
        ]);
        $user->givePermissionTo([
            Permission::findOrCreate('view-anggaran', 'web'),
            Permission::findOrCreate('kelola-anggaran', 'web'),
        ]);
        $fund = SumberDanaManual::create([
            'school_id' => 101,
            'kode' => 'BOS-2027',
            'nama' => 'BOS Reguler',
            'tahun' => 2027,
        ]);
        $program = Program::create(['nama_program' => 'Standar Isi']);
        $subProgram = SubProgram::create([
            'program_id' => $program->id,
            'nama_sub_program' => 'Pengembangan Kurikulum',
        ]);
        $activity = \App\Models\KegiatanManual::create([
            'school_id' => 101,
            'program_id' => $program->id,
            'sub_program_id' => $subProgram->id,
            'sumber_dana_id' => $fund->id,
            'id_kegiatan' => 'ACTIVITY-2027',
        ]);
        $uraian = \App\Models\UraianKegiatan::create([
            'sub_program_id' => $subProgram->id,
            'nama_uraian' => 'Penyediaan alat tulis',
        ]);
        $rekeningAtk = Korek::create([
            'kode' => '5.1.02.01.01.0012',
            'uraian_singkat' => 'Belanja ATK',
            'singkat' => 'B. ATK',
        ]);
        $rekeningBarang = Korek::create([
            'kode' => '5.1.02.01.01.0013',
            'uraian_singkat' => 'Belanja Barang Lainnya',
            'singkat' => 'B. Barang',
        ]);
        $komponenAtk = KomponenManual::create([
            'school_id' => 0,
            'korek_id' => $rekeningAtk->id,
            'id_komponen' => 'KERTAS-1',
            'tahun' => 2027,
            'nama' => 'Kertas HVS',
            'harga' => 50000,
        ]);
        $komponenBarang = KomponenManual::create([
            'school_id' => 0,
            'korek_id' => $rekeningBarang->id,
            'id_komponen' => 'TINTA-1',
            'tahun' => 2027,
            'nama' => 'Tinta Printer',
            'harga' => 75000,
        ]);

        $this->actingAs($user)
            ->post(route('rencana.kegiatan.store_komponen', $activity->id), [
                'uraian_id' => $uraian->id,
                'nama_rincian' => 'Belanja ATK',
                'rincian' => [
                    [
                        'komponen_manual_id' => $komponenAtk->id,
                        'korek_id' => $rekeningAtk->id,
                        'nama_komponen' => $komponenAtk->nama,
                        'harga_satuan' => 50000,
                        'volume' => 1,
                        'keterangan' => '2 rim',
                    ],
                    [
                        'komponen_manual_id' => $komponenBarang->id,
                        'korek_id' => $rekeningBarang->id,
                        'nama_komponen' => $komponenBarang->nama,
                        'harga_satuan' => 75000,
                        'volume' => 1,
                        'keterangan' => '1 botol',
                    ],
                ],
            ])->assertRedirect();

        $response = $this->get(route('rencana.kegiatan.tambah_komponen', $activity->id))
            ->assertOk()
            ->assertSee('Keterangan <span', false)
            ->assertSee('Contoh: Belanja ATK')
            ->assertSee('Belanja ATK')
            ->assertSee('5.1.02.01.01.0012 · Belanja ATK', false)
            ->assertSee('5.1.02.01.01.0013 · Belanja Barang Lainnya', false)
            ->assertSee('Kertas HVS')
            ->assertSee('Tinta Printer');

        $html = $response->getContent();
        $descriptionPosition = strpos($html, 'Belanja ATK');
        $atkCodePosition = strpos($html, '5.1.02.01.01.0012 · Belanja ATK');
        $atkComponentPosition = strpos($html, 'Kertas HVS');
        $otherCodePosition = strpos($html, '5.1.02.01.01.0013 · Belanja Barang Lainnya');
        $otherComponentPosition = strpos($html, 'Tinta Printer');

        $this->assertLessThan($atkCodePosition, $descriptionPosition);
        $this->assertLessThan($atkComponentPosition, $atkCodePosition);
        $this->assertLessThan($otherComponentPosition, $otherCodePosition);
    }

    public function test_component_catalog_is_filtered_by_active_year_with_legacy_items_available(): void
    {
        $user = User::factory()->create([
            'sekolah_id' => 101,
            'tahun_perencanaan_aktif' => 2027,
        ]);
        $user->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));
        $rekening = Korek::create([
            'kode' => '5.1.01',
            'uraian_singkat' => 'Belanja Pegawai',
            'singkat' => 'B. Pegawai',
        ]);

        foreach ([
            [2026, 'Komponen Tahun 2026'],
            [2027, 'Komponen Tahun 2027'],
            [0, 'Komponen Semua Tahun'],
        ] as [$tahun, $nama]) {
            KomponenManual::create([
                'school_id' => 0,
                'korek_id' => $rekening->id,
                'id_komponen' => 'KOMP-'.$tahun,
                'tahun' => $tahun,
                'nama' => $nama,
                'harga' => 10000,
            ]);
        }

        $this->actingAs($user)
            ->get(route('rencana.komponen', ['per_page' => 'all']))
            ->assertOk()
            ->assertSee('pada tahun 2027')
            ->assertSee('Komponen Tahun 2027')
            ->assertSee('Komponen Semua Tahun')
            ->assertDontSee('Komponen Tahun 2026');

        $this->getJson(route('rencana.api.komponen_by_korek', ['korek_id' => $rekening->id]))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonMissing(['nama' => 'Komponen Tahun 2026']);
    }

    public function test_only_admin_can_import_shared_components(): void
    {
        $permission = Permission::findOrCreate('kelola-anggaran', 'web');
        $nonAdmin = User::factory()->create(['sekolah_id' => 101]);
        $nonAdmin->givePermissionTo($permission);

        $this->actingAs($nonAdmin)
            ->get(route('rencana.komponen.import'))
            ->assertForbidden();

        $user = User::factory()->create(['sekolah_id' => 101]);
        $user->givePermissionTo($permission);
        $user->assignRole(Role::findOrCreate('admin', 'web'));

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
            ], [
                'idakun' => '4785',
                'rekening' => '5.1.02.01.01.0013 Belanja Barang Lainnya',
                'jumlah_komponen' => 1,
                'komponen' => [[
                    'idkomponen' => 'EXPORT-1',
                    'namakomponen' => 'Pasir untuk rekening berbeda',
                    'spek' => 'Ukuran lain',
                    'satuan' => 'M3',
                    'harga' => '270000',
                ]],
            ], [
                'kode_rekening' => '5.1.02.99',
                'uraian_rekening' => 'Belanja Bahan-Bahan Lainnya',
                'komponen' => [[
                    'idkomponen' => 'WRONG-ACCOUNT',
                    'namakomponen' => 'Komponen untuk rekening yang tidak ada',
                    'harga' => '1000',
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
            'school_id' => 0,
            'korek_id' => $rekeningExport->id,
            'id_komponen' => 'EXPORT-1',
            'tahun' => 2027,
            'nama' => 'Pasir',
            'spesifikasi' => 'Abu Batu',
            'satuan' => 'M3',
        ]);
        $this->assertDatabaseHas('komponen_manuals', [
            'school_id' => 0,
            'korek_id' => $rekeningLegacy->id,
            'id_komponen' => 'LEGACY-1',
            'tahun' => 0,
            'nama' => 'Paku',
            'spesifikasi' => 'Ukuran 5 cm',
            'satuan' => 'KG',
        ]);
        $this->assertDatabaseHas('komponen_manuals', [
            'school_id' => 0,
            'korek_id' => $rekeningLegacy->id,
            'id_komponen' => 'EXPORT-1',
            'nama' => 'Pasir untuk rekening berbeda',
        ]);
        $this->assertDatabaseMissing('komponen_manuals', [
            'id_komponen' => 'WRONG-ACCOUNT',
        ]);
    }
}
