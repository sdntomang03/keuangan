<?php

namespace Tests\Feature;

use App\Models\Belanja;
use App\Models\DasarPajak;
use App\Models\Rekanan;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BelanjaAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_view_or_update_another_schools_transaction(): void
    {
        $sekolahPemilik = $this->createSekolah('Sekolah Pemilik');
        $pemilik = User::factory()->create(['sekolah_id' => $sekolahPemilik->id]);

        $sekolahLain = $this->createSekolah('Sekolah Lain');
        $pengguna = User::factory()->create(['sekolah_id' => $sekolahLain->id]);
        $pengguna->givePermissionTo(Permission::create([
            'name' => 'input-belanja',
            'guard_name' => 'web',
        ]));

        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolahPemilik->id,
            'nama_rekanan' => 'Penyedia Pemilik',
        ]);

        $belanja = Belanja::create([
            'user_id' => $pemilik->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-01-15',
            'no_bukti' => 'BUKTI-PEMILIK',
            'uraian' => 'Transaksi milik sekolah lain',
            'subtotal' => 100000,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 100000,
        ]);

        $this->actingAs($pengguna)
            ->get(route('belanja.show', $belanja))
            ->assertNotFound();

        $this->get(route('belanja.edit', $belanja))
            ->assertNotFound();

        $this->put(route('belanja.update', $belanja), [
            'tanggal' => '2026-01-16',
            'no_bukti' => 'BUKTI-DIUBAH',
            'rekanan_id' => $rekanan->id,
            'uraian' => 'Transaksi diubah',
            'idbl' => 'KEGIATAN-1',
            'kodeakun' => 'AKUN-1',
            'items' => [[
                'idblrinci' => 'RINCIAN-1',
                'namakomponen' => 'Barang',
                'volume' => 1,
                'harga_satuan' => 100000,
            ]],
        ])->assertNotFound();

        $rekananPengguna = Rekanan::create([
            'sekolah_id' => $sekolahLain->id,
            'nama_rekanan' => 'Penyedia Pengguna',
        ]);
        $belanjaSendiri = Belanja::create([
            'user_id' => $pengguna->id,
            'rekanan_id' => $rekananPengguna->id,
            'tanggal' => '2026-01-15',
            'no_bukti' => 'BUKTI-PENGGUNA',
            'uraian' => 'Transaksi milik sekolah pengguna',
            'subtotal' => 100000,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 100000,
        ]);

        $this->get(route('belanja.json', $belanjaSendiri))
            ->assertOk();

        $this->assertDatabaseHas('belanjas', [
            'id' => $belanja->id,
            'no_bukti' => 'BUKTI-PEMILIK',
            'uraian' => 'Transaksi milik sekolah lain',
        ]);
    }

    public function test_belanja_json_reports_whether_the_transaction_has_ppn(): void
    {
        $sekolah = $this->createSekolah('Sekolah Pengguna');
        $user = User::factory()->create(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(Permission::create([
            'name' => 'input-belanja',
            'guard_name' => 'web',
        ]));
        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Penyedia',
        ]);
        $ppn = DasarPajak::create([
            'nama_pajak' => 'PPN',
            'persen' => 11,
            'jenis' => 'penambah',
        ]);
        $pph = DasarPajak::create([
            'nama_pajak' => 'PPh 21',
            'persen' => 5,
            'jenis' => 'pengurang',
        ]);

        $belanjaDenganPpn = Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-01-15',
            'no_bukti' => 'BUKTI-PPN',
            'uraian' => 'Transaksi dengan PPN',
            'subtotal' => 100000,
            'ppn' => 11000,
            'pph' => 0,
            'transfer' => 111000,
        ]);
        $belanjaDenganPpn->pajaks()->create([
            'dasar_pajak_id' => $ppn->id,
            'nominal' => 11000,
        ]);

        $belanjaTanpaPpn = Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-01-16',
            'no_bukti' => 'BUKTI-TANPA-PPN',
            'uraian' => 'Transaksi tanpa PPN',
            'subtotal' => 100000,
            'ppn' => 0,
            'pph' => 5000,
            'transfer' => 95000,
        ]);
        $belanjaTanpaPpn->pajaks()->create([
            'dasar_pajak_id' => $pph->id,
            'nominal' => 5000,
        ]);

        $this->actingAs($user)
            ->getJson(route('belanja.json', $belanjaDenganPpn))
            ->assertOk()
            ->assertJsonPath('belanja.has_ppn', true)
            ->assertJsonPath('belanja.persen_ppn', 11);

        $this->getJson(route('belanja.json', $belanjaTanpaPpn))
            ->assertOk()
            ->assertJsonPath('belanja.has_ppn', false);
    }

    private function createSekolah(string $nama): Sekolah
    {
        $user = User::factory()->create();

        return Sekolah::create([
            'user_id' => $user->id,
            'nama_sekolah' => $nama,
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
        ]);
    }
}
