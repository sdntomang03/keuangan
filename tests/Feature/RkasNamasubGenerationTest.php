<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Rkas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RkasNamasubGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_html_preview_generates_namasub_for_active_budget_without_saving_it(): void
    {
        $user = User::factory()->create(['sekolah_id' => 17]);
        $user->givePermissionTo(Permission::findOrCreate('kelola-anggaran', 'web'));
        $anggaran = Anggaran::create([
            'tahun' => '2027',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS Reguler 2027',
            'is_aktif' => true,
            'sekolah_id' => 17,
        ]);
        $rkas = Rkas::create([
            'idblrinci' => 'RKAS-NAMASUB-1',
            'idbl' => '622529',
            'anggaran_id' => $anggaran->id,
            'namakomponen' => 'P.C Unit',
            'spek' => 'Komputer untuk administrasi',
            'namasub' => 'Namasub lama',
        ]);
        $html = <<<'HTML'
            <!doctype html>
            <html><body>
                <table>
                    <thead><tr><td>Uraian</td></tr></thead>
                    <tbody>
                        <tr><td colspan="6"><span>05.09. Penyediaan Alat Multi Media Pembelajaran</span></td></tr>
                        <tr><td></td><td colspan="5"><span>:: 05.09.01. Pengadaan Komputer Desktop/Work-station untuk Pembelajaran, Administrasi dan Perpustakaan</span></td></tr>
                        <tr><td></td><td></td><td colspan="4"><span>::: Pengadaan Komputer</span></td></tr>
                        <tr>
                            <td><span class="text_blok">P.C Unit</span><br><span class="text_blok">Spesifikasi</span> : Komputer untuk administrasi</td>
                            <td>1 Unit</td><td>10.000</td><td>0</td><td>10.000</td>
                        </tr>
                    </tbody>
                </table>
            </body></html>
            HTML;

        config([
            'services.deepseek.api_key' => 'test-key',
            'services.deepseek.base_url' => 'https://api.deepseek.com',
        ]);
        Http::fake([
            'api.deepseek.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'matches' => [[
                                'rkas_id' => $rkas->id,
                                'html_index' => 0,
                                'confidence' => 0.98,
                            ]],
                        ]),
                    ],
                ]],
            ]),
        ]);

        $this->actingAs($user)
            ->get(route('rkas.index'))
            ->assertOk()
            ->assertSee('Generate Namasub dari HTML RKAS')
            ->assertSee(route('rkas.namasub.index'))
            ->assertDontSee('html-namasub-input')
            ->assertDontSee('Generate Preview dengan AI');

        $this->actingAs($user)
            ->get(route('rkas.namasub.index'))
            ->assertOk()
            ->assertSee('html-namasub-input')
            ->assertSee('Generate Preview dengan AI')
            ->assertSee('Simpan Pilihan')
            ->assertSee('2027');

        $this->actingAs($user)
            ->postJson(route('rkas.namasub.generate'), ['html' => $html])
            ->assertOk()
            ->assertJsonPath('anggaran_id', $anggaran->id)
            ->assertJsonPath('tahun', '2027')
            ->assertJsonPath('updates.0.rkas_id', $rkas->id)
            ->assertJsonPath('updates.0.namasub', '05.09.01. Pengadaan Komputer Desktop/Work-station untuk Pembelajaran, Administrasi dan Perpustakaan');

        $this->assertDatabaseHas('rkas', [
            'id' => $rkas->id,
            'namasub' => 'Namasub lama',
        ]);

        Http::assertSent(fn ($request): bool => ! str_contains($request['messages'][1]['content'], '<html'));
    }

    public function test_generated_namasub_saves_only_to_the_active_anggaran(): void
    {
        $user = User::factory()->create(['sekolah_id' => 17]);
        $user->givePermissionTo(Permission::findOrCreate('kelola-anggaran', 'web'));
        $anggaranAktif = Anggaran::create([
            'tahun' => '2027',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS Reguler 2027',
            'is_aktif' => true,
            'sekolah_id' => 17,
        ]);
        $anggaranLama = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS Reguler 2026',
            'is_aktif' => false,
            'sekolah_id' => 17,
        ]);
        $rkasAktif = Rkas::create([
            'idblrinci' => 'RKAS-AKTIF-1',
            'anggaran_id' => $anggaranAktif->id,
            'namakomponen' => 'Komponen aktif',
        ]);
        $rkasLama = Rkas::create([
            'idblrinci' => 'RKAS-LAMA-1',
            'anggaran_id' => $anggaranLama->id,
            'namakomponen' => 'Komponen lama',
        ]);

        $this->actingAs($user)
            ->postJson(route('rkas.namasub.save'), [
                'anggaran_id' => $anggaranAktif->id,
                'updates' => [
                    ['rkas_id' => $rkasAktif->id, 'namasub' => 'Namasub baru'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('updated', 1);

        $this->assertDatabaseHas('rkas', ['id' => $rkasAktif->id, 'namasub' => 'Namasub baru']);
        $this->assertDatabaseHas('rkas', ['id' => $rkasLama->id, 'namasub' => null]);

        $this->postJson(route('rkas.namasub.save'), [
            'anggaran_id' => $anggaranAktif->id,
            'updates' => [
                ['rkas_id' => $rkasLama->id, 'namasub' => 'Tidak boleh diubah'],
            ],
        ])->assertStatus(409);

        $this->assertDatabaseHas('rkas', ['id' => $rkasLama->id, 'namasub' => null]);
    }
}
