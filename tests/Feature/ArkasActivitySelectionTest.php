<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\ArkasAiSuggestion;
use App\Models\Barang;
use App\Models\Kegiatan;
use App\Models\Korek;
use App\Models\Rkas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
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
            'namasub' => '05.09.01. Pengadaan Komputer Desktop/Work-station untuk Pembelajaran, Administrasi dan Perpustakaan',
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
            ->assertDontSee('Komponen Kegiatan Kedua')
            ->assertDontSee('PPN (%)');

        $this->get(route('arkas.index', ['kegiatan_id' => 'KEG-1']))
            ->assertOk()
            ->assertSee('Komponen Kegiatan Pertama')
            ->assertSee('bg-amber-600')
            ->assertSee('Kegiatan Pertama')
            ->assertSee('Nama Sub')
            ->assertSee('05.09.01. Pengadaan Komputer Desktop/Work-station untuk Pembelajaran, Administrasi dan Perpustakaan')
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

    public function test_components_are_sorted_by_account_code_then_component_name(): void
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
        Kegiatan::create(['idbl' => 'KEG-URUT', 'namagiat' => 'Kegiatan Urut']);
        $kodeAkunPertama = Korek::create(['kode' => '5.1.02.01'])->id;
        $kodeAkunKedua = Korek::create(['kode' => '5.1.02.02'])->id;

        Rkas::create([
            'idblrinci' => 'RKAS-URUT-1',
            'idbl' => 'KEG-URUT',
            'anggaran_id' => $anggaran->id,
            'kodeakun' => $kodeAkunKedua,
            'namakomponen' => 'Komponen Beta',
        ]);
        Rkas::create([
            'idblrinci' => 'RKAS-URUT-2',
            'idbl' => 'KEG-URUT',
            'anggaran_id' => $anggaran->id,
            'kodeakun' => $kodeAkunPertama,
            'namakomponen' => 'Komponen Zulu',
        ]);
        Rkas::create([
            'idblrinci' => 'RKAS-URUT-3',
            'idbl' => 'KEG-URUT',
            'anggaran_id' => $anggaran->id,
            'kodeakun' => $kodeAkunPertama,
            'namakomponen' => 'Komponen Alpha',
        ]);

        $this->actingAs($user)
            ->get(route('arkas.index', ['kegiatan_id' => 'KEG-URUT']))
            ->assertOk()
            ->assertSeeInOrder([
                'Komponen Alpha',
                'Komponen Zulu',
                'Komponen Beta',
            ]);
    }

    public function test_detail_buttons_distinguish_applied_ai_ids_from_other_existing_ids(): void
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
        Kegiatan::create(['idbl' => 'KEG-AI', 'namagiat' => 'Kegiatan AI']);
        $rkasManual = Rkas::create([
            'idblrinci' => 'RKAS-ID-MANUAL',
            'idbl' => 'KEG-AI',
            'anggaran_id' => $anggaran->id,
            'namakomponen' => 'Komponen ID manual',
            'idkomponen' => 'ID-MANUAL',
        ]);
        $rkasAi = Rkas::create([
            'idblrinci' => 'RKAS-ID-AI',
            'idbl' => 'KEG-AI',
            'anggaran_id' => $anggaran->id,
            'namakomponen' => 'Komponen ID AI',
            'idkomponen' => 'ID-AI',
        ]);

        foreach ([[$rkasManual, 'ID-MANUAL', null], [$rkasAi, 'ID-AI', now()]] as [$rkas, $barangId, $selectedAt]) {
            ArkasAiSuggestion::create([
                'rkas_id' => $rkas->id,
                'barang_id' => $barangId,
                'barang_tahun' => 2026,
                'nama_barang' => 'Barang '.$barangId,
                'satuan' => 'unit',
                'harga_maksimal' => 100000,
                'ppn_persen' => 0,
                'matched_by' => $user->id,
                'selected_at' => $selectedAt,
            ]);
        }

        $response = $this->actingAs($user)
            ->get(route('arkas.index', ['kegiatan_id' => 'KEG-AI']))
            ->assertOk();

        preg_match('/<button type="button" id="btn-rinci-'.$rkasManual->id.'"([^>]*)>/', $response->getContent(), $manualButton);
        preg_match('/<button type="button" id="btn-rinci-'.$rkasAi->id.'"([^>]*)>/', $response->getContent(), $aiButton);

        $this->assertNotEmpty($manualButton);
        $this->assertNotEmpty($aiButton);
        $this->assertStringContainsString('bg-amber-600', $manualButton[1]);
        $this->assertStringContainsString('data-ai-id=""', $manualButton[1]);
        $this->assertStringContainsString('bg-blue-600', $aiButton[1]);
        $this->assertStringContainsString('data-ai-id="ID-AI"', $aiButton[1]);
    }

    public function test_ai_barang_search_uses_budget_year_account_code_and_exact_unit_price(): void
    {
        $user = User::factory()->create(['sekolah_id' => 17]);
        $user->givePermissionTo([
            Permission::findOrCreate('view-anggaran', 'web'),
            Permission::findOrCreate('kelola-anggaran', 'web'),
        ]);
        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS 2026',
            'nama_anggaran' => 'BOS Reguler 2026',
            'is_aktif' => true,
            'sekolah_id' => 17,
        ]);
        Kegiatan::create(['idbl' => '622529', 'namagiat' => 'Kegiatan Aktif']);
        $kodeRekening = Korek::create(['kode' => '5.1.02']);
        $rkas = Rkas::create([
            'idblrinci' => 'RKAS-AI-1',
            'idbl' => '622529',
            'anggaran_id' => $anggaran->id,
            'kodeakun' => $kodeRekening->id,
            'namakomponen' => 'Laptop untuk kantor',
            'spek' => 'Laptop kerja',
            'satuan' => 'unit',
            'hargasatuan' => 100000,
        ]);
        $rkasKedua = Rkas::create([
            'idblrinci' => 'RKAS-AI-2',
            'idbl' => '622529',
            'anggaran_id' => $anggaran->id,
            'kodeakun' => $kodeRekening->id,
            'namakomponen' => 'Monitor kantor',
            'satuan' => 'unit',
            'hargasatuan' => 50000,
        ]);

        $this->buatBarang('BARANG-SESUAI', 2026, 'Laptop kantor', 100000);
        $this->buatBarang('BARANG-HARGA-BEDA', 2026, 'Laptop kantor dengan harga berbeda', 110000);
        $this->buatBarang('BARANG-REKENING-BEDA', 2026, 'Laptop kantor rekening lain', 100000, '5.1.02.02');
        $this->buatBarang('BARANG-TAHUN-LAIN', 2025, 'Laptop kantor', 100000);

        config([
            'services.deepseek.api_key' => 'test-key',
            'services.deepseek.base_url' => 'https://api.deepseek.com',
        ]);
        Http::fake([
            'api.deepseek.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'id_barang' => 'BARANG-SESUAI',
                            'alasan' => 'Nama dan satuan sesuai.',
                        ]),
                    ],
                ]],
            ]),
        ]);

        $this->actingAs($user)
            ->get(route('arkas.index', ['kegiatan_id' => '622529']))
            ->assertOk()
            ->assertSee('Cari ID dengan AI')
            ->assertSee('untuk semua komponen')
            ->assertSee('Simpan ID rekomendasi AI')
            ->assertSee('Cari ID Barang dengan AI')
            ->assertSee('Tanpa PPN')
            ->assertSee('Pajak (%)')
            ->assertSee('data-rkas-ids="'.$rkas->id.','.$rkasKedua->id.'"', false);

        $this->actingAs($user)
            ->postJson(route('arkas.cari-id', ['kegiatanId' => '622529', 'id' => $rkas->id]), [
                'ppn_persen' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('id_barang', 'BARANG-SESUAI')
            ->assertJsonPath('harga_barang', 100000)
            ->assertJsonPath('alasan', 'Nama dan satuan sesuai.');

        $this->assertDatabaseHas('arkas_ai_suggestions', [
            'rkas_id' => $rkas->id,
            'barang_id' => 'BARANG-SESUAI',
            'barang_tahun' => 2026,
            'ppn_persen' => 0,
        ]);

        Http::assertSent(function ($request): bool {
            $prompt = json_decode($request['messages'][1]['content'], true);
            $candidateIds = array_column($prompt['kandidat_barang'], 'id_barang');

            return in_array('BARANG-SESUAI', $candidateIds, true)
                && ! in_array('BARANG-HARGA-BEDA', $candidateIds, true)
                && ! in_array('BARANG-REKENING-BEDA', $candidateIds, true)
                && ! in_array('BARANG-TAHUN-LAIN', $candidateIds, true)
                && $prompt['kode_rekening_rkas'] === '5.1.02'
                && (float) $prompt['harga_satuan_rkas'] === 100000.0
                && $prompt['kandidat_barang'][0]['kode_rekening'] === '5.1.02'
                && $prompt['kandidat_barang'][0]['harga_barang'] === 100000;
        });

        Barang::where('id_barang', 'BARANG-SESUAI')->delete();

        $this->actingAs($user)
            ->postJson(route('arkas.cari-id', ['kegiatanId' => '622529', 'id' => $rkas->id]), [
                'ppn_persen' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('batas_harga', 100000);
    }

    public function test_ai_barang_search_applies_selected_tax_or_can_search_without_tax(): void
    {
        $user = User::factory()->create(['sekolah_id' => 17]);
        $user->givePermissionTo([
            Permission::findOrCreate('view-anggaran', 'web'),
            Permission::findOrCreate('kelola-anggaran', 'web'),
        ]);
        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS 2026',
            'nama_anggaran' => 'BOS Reguler 2026',
            'is_aktif' => true,
            'sekolah_id' => 17,
        ]);
        Kegiatan::create(['idbl' => '622529', 'namagiat' => 'Kegiatan Aktif']);
        $kodeRekening = Korek::create(['kode' => '5.1.02']);
        $rkas = Rkas::create([
            'idblrinci' => 'RKAS-TANPA-PPN',
            'idbl' => '622529',
            'anggaran_id' => $anggaran->id,
            'kodeakun' => $kodeRekening->id,
            'namakomponen' => 'Laptop untuk kantor',
            'spek' => 'Laptop kerja',
            'satuan' => 'unit',
            'hargasatuan' => 100000,
        ]);
        $this->buatBarang('BARANG-TANPA-PPN', 2026, 'Laptop kantor', 100000);
        $this->buatBarang('BARANG-DENGAN-PPN', 2026, 'Laptop kantor pajak', 110000);
        $this->buatBarang('BARANG-HARGA-TIDAK-SAMA', 2026, 'Laptop kantor premium', 100001);

        config([
            'services.deepseek.api_key' => 'test-key',
            'services.deepseek.base_url' => 'https://api.deepseek.com',
        ]);
        Http::fake([
            'api.deepseek.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'id_barang' => 'BARANG-DENGAN-PPN',
                            'alasan' => 'Nama dan harga sesuai dengan RKAS.',
                        ]),
                    ],
                ]],
            ]),
        ]);

        $this->actingAs($user)
            ->postJson(route('arkas.cari-id', ['kegiatanId' => '622529', 'id' => $rkas->id]), [
                'ppn_persen' => 10,
            ])
            ->assertOk()
            ->assertJsonPath('id_barang', 'BARANG-DENGAN-PPN')
            ->assertJsonPath('harga_barang', 110000)
            ->assertJsonPath('batas_harga', 110000);

        $this->assertDatabaseHas('arkas_ai_suggestions', [
            'rkas_id' => $rkas->id,
            'barang_id' => 'BARANG-DENGAN-PPN',
            'ppn_persen' => 10,
        ]);

        Http::assertSent(function ($request): bool {
            $prompt = json_decode($request['messages'][1]['content'], true);
            $candidateIds = array_column($prompt['kandidat_barang'], 'id_barang');

            return in_array('BARANG-DENGAN-PPN', $candidateIds, true)
                && ! in_array('BARANG-TANPA-PPN', $candidateIds, true)
                && ! in_array('BARANG-HARGA-TIDAK-SAMA', $candidateIds, true)
                && (float) $prompt['harga_satuan_rkas'] === 100000.0
                && (float) $prompt['ppn_persen'] === 10.0
                && (float) $prompt['harga_pencocokan'] === 110000.0;
        });
    }

    public function test_bulk_save_applies_valid_ai_suggestions_even_when_components_already_have_ids(): void
    {
        $user = User::factory()->create(['sekolah_id' => 17]);
        $user->givePermissionTo([
            Permission::findOrCreate('view-anggaran', 'web'),
            Permission::findOrCreate('kelola-anggaran', 'web'),
        ]);
        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS 2026',
            'nama_anggaran' => 'BOS Reguler 2026',
            'is_aktif' => true,
            'sekolah_id' => 17,
        ]);
        Kegiatan::create(['idbl' => '622529', 'namagiat' => 'Kegiatan Aktif']);
        $kodeRekening = Korek::create(['kode' => '5.1.02']);
        $rkasKosong = Rkas::create([
            'idblrinci' => 'RKAS-BULK-KOSONG',
            'idbl' => '622529',
            'anggaran_id' => $anggaran->id,
            'kodeakun' => $kodeRekening->id,
            'namakomponen' => 'Laptop kantor',
            'hargasatuan' => 100000,
        ]);
        $rkasSudahTerisi = Rkas::create([
            'idblrinci' => 'RKAS-BULK-TERISI',
            'idbl' => '622529',
            'anggaran_id' => $anggaran->id,
            'kodeakun' => $kodeRekening->id,
            'namakomponen' => 'Monitor kantor',
            'hargasatuan' => 100000,
            'idkomponen' => 'ID-MANUAL',
        ]);
        $this->buatBarang('ID-REKOMENDASI', 2026, 'Laptop kantor', 100000);
        $this->buatBarang('ID-REKOMENDASI-MANUAL', 2026, 'Monitor kantor', 100000);

        foreach ([
            [$rkasKosong, 'ID-REKOMENDASI', 'Laptop kantor'],
            [$rkasSudahTerisi, 'ID-REKOMENDASI-MANUAL', 'Monitor kantor'],
        ] as [$rkas, $barangId, $namaBarang]) {
            ArkasAiSuggestion::create([
                'rkas_id' => $rkas->id,
                'barang_id' => $barangId,
                'barang_tahun' => 2026,
                'nama_barang' => $namaBarang,
                'satuan' => 'unit',
                'harga_maksimal' => 100000,
                'ppn_persen' => 0,
                'alasan' => 'Nama sesuai.',
                'matched_by' => $user->id,
            ]);
        }

        $this->actingAs($user)
            ->postJson(route('arkas.simpan-semua-saran', ['kegiatanId' => '622529']))
            ->assertOk()
            ->assertJsonPath('updated', 2)
            ->assertJsonPath('skipped', 0)
            ->assertJsonPath('items.0.rkas_id', $rkasKosong->id)
            ->assertJsonPath('items.0.idkomponen', 'ID-REKOMENDASI');

        $this->assertDatabaseHas('rkas', [
            'id' => $rkasKosong->id,
            'idkomponen' => 'ID-REKOMENDASI',
        ]);
        $this->assertDatabaseHas('rkas', [
            'id' => $rkasSudahTerisi->id,
            'idkomponen' => 'ID-REKOMENDASI-MANUAL',
        ]);
        $this->assertNotNull(ArkasAiSuggestion::where('rkas_id', $rkasKosong->id)->value('selected_at'));
        $this->assertNotNull(ArkasAiSuggestion::where('rkas_id', $rkasSudahTerisi->id)->value('selected_at'));
    }

    public function test_bendahara_can_choose_a_saved_ai_suggestion_from_component_detail(): void
    {
        $user = User::factory()->create(['sekolah_id' => 17]);
        $user->assignRole(Role::findOrCreate('bendahara', 'web'));
        $user->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));
        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS 2026',
            'nama_anggaran' => 'BOS Reguler 2026',
            'is_aktif' => true,
            'sekolah_id' => 17,
        ]);
        Kegiatan::create(['idbl' => '622529', 'namagiat' => 'Kegiatan Aktif']);
        $kodeRekening = Korek::create(['kode' => '5.1.02']);
        $rkas = Rkas::create([
            'idblrinci' => 'RKAS-BENDAHARA-1',
            'idbl' => '622529',
            'anggaran_id' => $anggaran->id,
            'kodeakun' => $kodeRekening->id,
            'namakomponen' => 'Laptop kantor',
            'hargasatuan' => 100000,
        ]);
        $this->buatBarang('BARANG-PILIH', 2026, 'Laptop kantor', 100000);
        $saran = ArkasAiSuggestion::create([
            'rkas_id' => $rkas->id,
            'barang_id' => 'BARANG-PILIH',
            'barang_tahun' => 2026,
            'nama_barang' => 'Laptop kantor',
            'satuan' => 'unit',
            'harga_maksimal' => 100000,
            'ppn_persen' => 0,
            'alasan' => 'Nama sesuai.',
            'matched_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('arkas.index', ['kegiatan_id' => '622529']))
            ->assertOk()
            ->assertSee('Rekomendasi ID Barang dari AI')
            ->assertSee('Gunakan ID barang ini');

        $this->getJson(route('arkas.saran-ai', ['kegiatanId' => '622529', 'id' => $rkas->id]))
            ->assertOk()
            ->assertJsonPath('suggestion.id_barang', 'BARANG-PILIH')
            ->assertJsonPath('suggestion.nama_barang', 'Laptop kantor');

        $this->postJson(route('arkas.pilih-saran', ['kegiatanId' => '622529', 'id' => $rkas->id]))
            ->assertOk()
            ->assertJsonPath('idkomponen', 'BARANG-PILIH');

        $this->assertDatabaseHas('rkas', [
            'id' => $rkas->id,
            'idkomponen' => 'BARANG-PILIH',
        ]);
        $this->assertNotNull($saran->fresh()->selected_at);
    }

    private function buatBarang(string $id, int $tahun, string $nama, int $hargaMaksimal, string $kodeRekening = '5.1.02'): void
    {
        Barang::create([
            'id_barang' => $id,
            'tahun' => $tahun,
            'kode_rekening' => $kodeRekening,
            'nama_rekening' => 'Belanja Barang',
            'nama_barang' => $nama,
            'satuan' => 'unit',
            'harga_barang' => $hargaMaksimal,
            'harga_minimal' => $hargaMaksimal,
            'harga_maksimal' => $hargaMaksimal,
            'kode_belanja' => '5.1.02.01',
            'kategori' => 'Barang',
            'digunakan_rkas' => false,
        ]);
    }
}
