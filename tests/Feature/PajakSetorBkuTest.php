<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\Bku;
use App\Models\DasarPajak;
use App\Models\Pajak;
use App\Models\Rekanan;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PajakSetorBkuTest extends TestCase
{
    use RefreshDatabase;

    public function test_tax_deposit_bku_entry_uses_the_expense_proof_number(): void
    {
        $user = User::factory()->create(['sekolah_id' => null]);
        $sekolah = Sekolah::create([
            'user_id' => $user->id,
            'nama_sekolah' => 'SDN Uji',
            'nama_kepala_sekolah' => 'Kepala',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 4,
        ]);
        $user->update(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(
            Permission::findOrCreate('view-anggaran', 'web'),
            Permission::findOrCreate('kelola-anggaran', 'web'),
        );

        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS Reguler',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);
        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Uji',
        ]);
        $belanja = Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-04-15',
            'no_bukti' => 'BUKTI-BELANJA-001',
            'uraian' => 'fotokopi Sumatif Akhir Semester 1 kelas rendah',
            'subtotal' => 100000,
            'ppn' => 0,
            'pph' => 10000,
            'transfer' => 90000,
            'status' => Belanja::STATUS_POSTED,
            'anggaran_id' => $anggaran->id,
            'tw' => 4,
        ]);
        $masterPajak = DasarPajak::create([
            'nama_pajak' => 'PPh 22',
            'persen' => 2,
        ]);
        $pajak = Pajak::create([
            'belanja_id' => $belanja->id,
            'dasar_pajak_id' => $masterPajak->id,
            'nominal' => 10000,
            'is_terima' => true,
            'is_setor' => false,
        ]);

        $this->actingAs($user);
        app(\App\Services\BelanjaService::class)->postingKeBku(
            $belanja->load('pajaks.masterPajak', 'rekanan'),
            $anggaran,
            $sekolah
        );

        $this->actingAs($user)
            ->post(route('pajak.proses-setor', $pajak->id), [
                'tanggal_setor' => '2026-04-20',
            ])
            ->assertRedirect(route('pajak.siap-setor'))
            ->assertSessionHas('success');

        $bkuSetor = Bku::where('pajak_id', $pajak->id)
            ->where('kredit', '>', 0)
            ->firstOrFail();

        $this->assertSame('BUKTI-BELANJA-001', $bkuSetor->no_bukti);
        $this->assertSame('2026-04-20', $bkuSetor->tanggal);
        $this->assertSame(10000.0, (float) $bkuSetor->kredit);
        $this->assertSame(
            'Disetor PPh 22 atas SPJ Belanja fotokopi Sumatif Akhir Semester 1 kelas rendah TW 4 tahun 2026',
            $bkuSetor->uraian
        );
        $this->assertStringNotContainsString('NTPN', $bkuSetor->uraian);
        $this->assertSame(
            'Dibayar fotokopi Sumatif Akhir Semester 1 kelas rendah dari SDN Uji TW 4 tahun 2026 kepada Toko Uji',
            Bku::where('belanja_id', $belanja->id)->whereNull('pajak_id')->firstOrFail()->uraian
        );
        $this->assertSame(
            'Diterima PPh 22 fotokopi Sumatif Akhir Semester 1 kelas rendah dari SDN Uji TW 4 tahun 2026 kepada Toko Uji',
            Bku::where('belanja_id', $belanja->id)->where('pajak_id', $pajak->id)->where('debit', '>', 0)->firstOrFail()->uraian
        );
        $this->get(route('belanja.json', $belanja->id))
            ->assertOk()
            ->assertJsonPath('belanja.anggaran.tahun', '2026');

        $this->actingAs($user)
            ->get(route('bku.index'))
            ->assertOk()
            ->assertDontSee(route('bku.unpost', $belanja->id));

        $this->put(route('bku.unpost', $belanja->id))
            ->assertSessionHas('error', 'Hapus semua setoran pajak terkait terlebih dahulu sebelum membatalkan posting belanja.');

        $this->assertSame(Belanja::STATUS_POSTED, $belanja->fresh()->status);
        $this->assertDatabaseHas('bkus', ['id' => $bkuSetor->id]);

        $this->delete(route('pajak.hapus_setor', $pajak->id))
            ->assertSessionHas('success');

        $this->get(route('bku.index'))
            ->assertOk()
            ->assertSee('data-uraian="fotokopi Sumatif Akhir Semester 1 kelas rendah"', false)
            ->assertSee('data-rekanan="Toko Uji"', false)
            ->assertSee('data-jumlah="100000"', false);

        $this->put(route('bku.unpost', $belanja->id))
            ->assertSessionHas('success');

        $this->assertSame(Belanja::STATUS_DRAFT, $belanja->fresh()->status);
    }
}
