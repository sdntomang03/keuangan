<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\RefEkskul;
use App\Models\Rekanan;
use App\Models\Sekolah;
use App\Models\SpjEkskul;
use App\Models\SpjEkskulDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EkskulMateriGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_materi_generation_uses_deepseek_and_returns_expected_number_of_materials(): void
    {
        [$user, $spj] = $this->buatSpjEkskul();
        config([
            'services.deepseek.api_key' => 'test-key',
            'services.deepseek.base_url' => 'https://api.deepseek.com',
        ]);
        Http::fake([
            'api.deepseek.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'materi' => ['Pengenalan alat', 'Latihan teknik dasar'],
                        ]),
                    ],
                ]],
            ]),
        ]);

        $this->actingAs($user)
            ->get(route('ekskul.create_bulk', $spj->belanja_id))
            ->assertOk()
            ->assertSee('DeepSeek')
            ->assertDontSee('Gemini')
            ->assertDontSee('apiKey');

        $this->actingAs($user)
            ->postJson(route('ekskul.generate_materi', $spj->belanja_id), ['triwulan' => 1])
            ->assertOk()
            ->assertExactJson([
                'materi' => ['Pengenalan alat', 'Latihan teknik dasar'],
            ]);

        Http::assertSent(function ($request): bool {
            $input = json_decode($request['messages'][1]['content'], true);

            return $request->url() === 'https://api.deepseek.com/chat/completions'
                && $input['nama_ekskul'] === 'Pramuka'
                && $input['triwulan'] === 1
                && $input['jumlah_pertemuan'] === 2;
        });
    }

    public function test_bulk_materi_generation_rejects_a_deepseek_response_with_the_wrong_item_count(): void
    {
        [$user, $spj] = $this->buatSpjEkskul();
        config([
            'services.deepseek.api_key' => 'test-key',
            'services.deepseek.base_url' => 'https://api.deepseek.com',
        ]);
        Http::fake([
            'api.deepseek.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode(['materi' => ['Hanya satu materi']]),
                    ],
                ]],
            ]),
        ]);

        $this->actingAs($user)
            ->postJson(route('ekskul.generate_materi', $spj->belanja_id), ['triwulan' => 2])
            ->assertStatus(502)
            ->assertJsonPath('message', 'DeepSeek mengembalikan jumlah atau format materi yang tidak valid. Coba generate kembali.');
    }

    public function test_simple_materi_generation_uses_deepseek_for_remaining_meetings(): void
    {
        [$user, $spj] = $this->buatSpjEkskul();
        SpjEkskulDetail::create([
            'spj_ekskul_id' => $spj->id,
            'tanggal_kegiatan' => '2026-03-01 14:00:00',
            'materi' => 'Materi yang sudah terisi',
        ]);
        config([
            'services.deepseek.api_key' => 'test-key',
            'services.deepseek.base_url' => 'https://api.deepseek.com',
        ]);
        Http::fake([
            'api.deepseek.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode(['materi' => ['Latihan lanjutan']]),
                    ],
                ]],
            ]),
        ]);

        $this->actingAs($user)
            ->get(route('ekskul.create_sederhana', $spj->belanja_id))
            ->assertOk()
            ->assertSee('Buat Materi Otomatis (DeepSeek)')
            ->assertDontSee('Gemini')
            ->assertDontSee('apiKey');

        $this->actingAs($user)
            ->postJson(route('ekskul.generate_materi_sederhana', $spj->belanja_id))
            ->assertOk()
            ->assertExactJson(['materi' => ['Latihan lanjutan']]);

        Http::assertSent(function ($request): bool {
            $input = json_decode($request['messages'][1]['content'], true);

            return $input['triwulan'] === 1 && $input['jumlah_pertemuan'] === 1;
        });
    }

    private function buatSpjEkskul(): array
    {
        $owner = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $owner->id,
            'nama_sekolah' => 'SDN Uji',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 1,
        ]);
        $user = User::factory()->create(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(Permission::findOrCreate('input-ekskul', 'web'));
        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS Reguler 2026',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);
        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Pelatih Uji',
        ]);
        $belanja = Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-03-01',
            'no_bukti' => '001/KW/BOSP/TWI/2026',
            'uraian' => 'Honor Ekskul Pramuka',
            'subtotal' => 100000,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 100000,
            'anggaran_id' => $anggaran->id,
            'status' => Belanja::STATUS_DRAFT,
            'tw' => 1,
        ]);
        $ekskul = RefEkskul::create([
            'nama' => 'Pramuka',
            'rekanan_id' => $rekanan->id,
            'sekolah_id' => $sekolah->id,
        ]);
        $spj = SpjEkskul::create([
            'belanja_id' => $belanja->id,
            'rekanan_id' => $rekanan->id,
            'ref_ekskul_id' => $ekskul->id,
            'tw' => 1,
            'jumlah_pertemuan' => 2,
            'honor' => 50000,
            'total_honor' => 100000,
            'pph_persen' => 0,
            'pph_nominal' => 0,
            'total_netto' => 100000,
        ]);

        return [$user, $spj];
    }
}
