<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\Korek;
use App\Models\Rekanan;
use App\Models\Sekolah;
use App\Models\Surat;
use App\Models\User;
use App\Models\PenomoranSurat;
use App\Services\SuratNumberingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PersuratanTriwulanAktifTest extends TestCase
{
    use RefreshDatabase;

    public function test_penomoran_defaults_to_the_active_budget_year(): void
    {
        ['user' => $user, 'sekolah' => $sekolah] = $this->createContext();
        $tahunAnggaranBaru = ((int) date('Y')) + 1;
        $anggaran = Anggaran::where('sekolah_id', $sekolah->id)->firstOrFail();
        $anggaran->update(['tahun' => $tahunAnggaranBaru]);
        $sekolah->update(['anggaran_id_aktif' => $anggaran->id]);

        $this->actingAs($user)
            ->get(route('penomoran-surat.index'))
            ->assertOk()
            ->assertSee('name="tahun" value="'.$tahunAnggaranBaru.'"', false);

        $this->actingAs($user)
            ->post(route('penomoran-surat.store'), [
                'tahun' => $tahunAnggaranBaru,
                'triwulan' => 2,
                'nomor_awal' => 20,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('penomoran_surats', [
            'sekolah_id' => $sekolah->id,
            'tahun' => $tahunAnggaranBaru,
            'triwulan' => 2,
            'nomor_awal' => 20,
        ]);
    }

    public function test_surat_numbering_service_uses_configured_start_number(): void
    {
        ['sekolah' => $sekolah, 'suratAktif' => $suratAktif] = $this->createContext();
        $sekolah->update(['kode_surat' => 'SDN.UJI']);
        PenomoranSurat::create([
            'sekolah_id' => $sekolah->id,
            'tahun' => (int) date('Y'),
            'triwulan' => 2,
            'nomor_awal' => 20,
        ]);

        app(SuratNumberingService::class)->resequence(
            $sekolah->id,
            (int) date('Y'),
            2,
        );

        $this->assertDatabaseHas('surats', [
            'id' => $suratAktif->id,
            'nomor_surat' => '020/SDN.UJI',
        ]);
    }

    public function test_rekap_surat_uses_active_budget_year(): void
    {
        ['user' => $user, 'sekolah' => $sekolah] = $this->createContext();
        $anggaran = Anggaran::where('sekolah_id', $sekolah->id)->firstOrFail();
        $tahunBaru = ((int) date('Y')) + 1;
        $anggaran->update(['tahun' => $tahunBaru]);
        $sekolah->update(['anggaran_id_aktif' => $anggaran->id]);

        $this->actingAs($user)
            ->get(route('surat.rekap_triwulan'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('surat.rekap_triwulan', ['format' => 'excel']))
            ->assertOk();
    }

    public function test_other_correspondence_is_added_to_the_active_quarter_number_sequence(): void
    {
        ['user' => $user, 'suratAktif' => $suratAktif] = $this->createContext();

        $this->actingAs($user)
            ->post(route('surat.lainnya.store'), [
                'tanggal_surat' => '2026-04-16',
                'keterangan' => 'Surat Pembatalan Transfer',
            ])
            ->assertRedirect(route('surat.daftar', ['tw' => 2]))
            ->assertSessionHas('success');

        $suratLainnya = Surat::where('jenis_surat', 'LAINNYA')->firstOrFail();

        $this->assertDatabaseHas('surats', [
            'id' => $suratLainnya->id,
            'sekolah_id' => $user->sekolah_id,
            'belanja_id' => null,
            'triwulan' => 2,
            'nomor_surat' => '002/000',
            'tanggal_surat' => '2026-04-16 00:00:00',
            'keterangan' => 'Surat Pembatalan Transfer',
        ]);
        $this->assertDatabaseHas('surats', [
            'id' => $suratAktif->id,
            'nomor_surat' => '001/000',
        ]);

        $this->put(route('surat.update', $suratLainnya->id), [
            'tanggal_surat' => '2026-04-17',
            'keterangan' => 'Pembatalan transfer bank',
        ])->assertRedirect();

        $this->assertDatabaseHas('surats', [
            'id' => $suratLainnya->id,
            'keterangan' => 'Pembatalan transfer bank',
            'nomor_surat' => '002/000',
        ]);
        $this->get(route('surat.index_semua'))
            ->assertOk()
            ->assertSee('Surat Lainnya')
            ->assertSee('Pembatalan transfer bank');

        $this->get(route('surat.daftar'))
            ->assertOk()
            ->assertSee('Catat Surat Lainnya')
            ->assertSee(route('surat.lainnya.store'))
            ->assertSee('aria-modal="true"', false)
            ->assertSee('tanggal_surat_lainnya')
            ->assertSee('keterangan_surat_lainnya');

        $pdfResponse = $this->get(route('surat.rekap_triwulan'))->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }

    public function test_inactive_quarter_is_read_only_for_correspondence_and_related_updates(): void
    {
        ['user' => $user, 'sekolah' => $sekolah, 'belanjaAktif' => $belanjaAktif, 'belanjaLama' => $belanjaLama,
            'suratAktif' => $suratAktif, 'suratLama' => $suratLama] = $this->createContext();

        $this->actingAs($user)
            ->get(route('surat.index', $belanjaLama->id))
            ->assertOk()
            ->assertDontSee(route('surat.generate', $belanjaLama->id))
            ->assertDontSee(route('belanja.edit_penawaran', $belanjaLama->id))
            ->assertDontSee(route('surat.store_parsial', $belanjaLama->id))
            ->assertDontSee(route('surat.update', $suratLama->id))
            ->assertDontSee(route('surat.update_tw', $belanjaLama->id));

        $this->get(route('surat.index', $belanjaAktif->id))
            ->assertOk()
            ->assertSee(route('surat.generate', $belanjaAktif->id))
            ->assertSee(route('belanja.edit_penawaran', $belanjaAktif->id))
            ->assertSee(route('surat.store_parsial', $belanjaAktif->id))
            ->assertSee(route('surat.update', $suratAktif->id));

        $this->get(route('surat.daftar', ['tw' => 1]))
            ->assertOk()
            ->assertDontSee(route('surat.regenerate_all'));
        $this->get(route('surat.daftar', ['tw' => 2]))
            ->assertOk()
            ->assertSee(route('surat.regenerate_all'));
        $this->get(route('penomoran-surat.index'))
            ->assertOk()
            ->assertSee('Triwulan 2')
            ->assertDontSee('<option value="1">', false);
        $this->get(route('surat.index_semua'))->assertOk();

        $suratCount = Surat::count();

        $this->post(route('surat.generate', $belanjaLama->id))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->put(route('surat.update', $suratLama->id), [
            'tanggal_surat' => '2026-01-20',
        ])->assertRedirect()->assertSessionHas('error');
        $this->post(route('surat.store_parsial', $belanjaLama->id))
            ->assertRedirect()->assertSessionHas('error');
        $this->get(route('belanja.edit_penawaran', $belanjaLama->id))
            ->assertRedirect(route('surat.index', $belanjaLama->id))
            ->assertSessionHas('error');
        $this->put(route('belanja.update_penawaran', $belanjaLama->id))
            ->assertRedirect(route('surat.index', $belanjaLama->id))
            ->assertSessionHas('error');
        $this->put(route('surat.update_tw', $belanjaLama->id), ['tw' => 3])
            ->assertRedirect()->assertSessionHas('error');
        $this->delete(route('surat.destroy', $suratLama->id))
            ->assertRedirect()->assertSessionHas('error');
        $this->post(route('surat.hapus_banyak'), ['surat_ids' => [$suratLama->id]])
            ->assertRedirect()->assertSessionHas('error');

        $this->assertSame($suratCount, Surat::count());
        $this->assertDatabaseHas('belanjas', ['id' => $belanjaLama->id, 'tw' => 1]);
        $this->assertDatabaseHas('surats', ['id' => $suratLama->id, 'nomor_surat' => 'LAMA-001']);

        $this->get(route('surat.regenerate_all'))->assertRedirect();
        $this->assertDatabaseHas('surats', ['id' => $suratLama->id, 'nomor_surat' => 'LAMA-001']);
        $this->assertDatabaseMissing('surats', ['id' => $suratAktif->id, 'nomor_surat' => 'AKTIF-001']);

        $this->post(route('penomoran-surat.store'), [
            'tahun' => (int) date('Y'),
            'triwulan' => 1,
            'nomor_awal' => 20,
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseMissing('penomoran_surats', ['sekolah_id' => $sekolah->id, 'triwulan' => 1]);

        $this->post(route('penomoran-surat.store'), [
            'tahun' => (int) date('Y'),
            'triwulan' => 2,
            'nomor_awal' => 20,
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('penomoran_surats', [
            'sekolah_id' => $sekolah->id,
            'triwulan' => 2,
            'nomor_awal' => 20,
        ]);

        $this->createSurat($sekolah, $belanjaAktif, 2, '024/SDN', '2026-05-01');
        $this->createSurat($sekolah, $belanjaAktif, 2, '027/SDN', '2026-05-02');
        $this->createSurat($sekolah, $belanjaLama, 1, '099/SDN', '2026-01-16');

        $this->get(route('penomoran-surat.index'))
            ->assertOk()
            ->assertSee('Nomor Akhir')
            ->assertSee('020')
            ->assertSee('027')
            ->assertDontSee('099');
    }

    private function createContext(): array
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
            'triwulan_aktif' => 2,
        ]);
        $user = User::factory()->create(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(
            Permission::findOrCreate('view-anggaran', 'web'),
            Permission::findOrCreate('input-belanja', 'web'),
            Permission::findOrCreate('kelola-anggaran', 'web'),
        );
        $anggaran = Anggaran::create([
            'tahun' => date('Y'),
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS Reguler',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);
        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Uji',
        ]);
        $korek = Korek::create([
            'kode' => '5.1.02.01',
            'singkat' => 'BARANG',
        ]);
        $belanjaLama = $this->createBelanja($user, $rekanan, $anggaran, $korek, 1, 'BUKTI-TW-1');
        $belanjaAktif = $this->createBelanja($user, $rekanan, $anggaran, $korek, 2, 'BUKTI-TW-2');

        $suratLama = $this->createSurat($sekolah, $belanjaLama, 1, 'LAMA-001', '2026-01-15');
        $suratAktif = $this->createSurat($sekolah, $belanjaAktif, 2, 'AKTIF-001', '2026-04-15');

        return compact('user', 'sekolah', 'belanjaLama', 'belanjaAktif', 'suratLama', 'suratAktif');
    }

    private function createBelanja(
        User $user,
        Rekanan $rekanan,
        Anggaran $anggaran,
        Korek $korek,
        int $triwulan,
        string $noBukti,
    ): Belanja {
        return Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-04-15',
            'no_bukti' => $noBukti,
            'uraian' => 'Belanja uji',
            'subtotal' => 100000,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 100000,
            'anggaran_id' => $anggaran->id,
            'kodeakun' => $korek->id,
            'tw' => $triwulan,
            'status' => Belanja::STATUS_POSTED,
        ]);
    }

    private function createSurat(
        Sekolah $sekolah,
        Belanja $belanja,
        int $triwulan,
        string $nomorSurat,
        string $tanggalSurat,
    ): Surat {
        return Surat::create([
            'sekolah_id' => $sekolah->id,
            'belanja_id' => $belanja->id,
            'triwulan' => $triwulan,
            'jenis_surat' => 'PH',
            'nomor_surat' => $nomorSurat,
            'tanggal_surat' => $tanggalSurat,
        ]);
    }
}
