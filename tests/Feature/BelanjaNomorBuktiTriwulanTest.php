<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\Bku;
use App\Models\Korek;
use App\Models\Penerimaan;
use App\Models\Npd;
use App\Models\RefEkskul;
use App\Models\Rekanan;
use App\Models\SpjEkskul;
use App\Models\Sekolah;
use App\Models\User;
use App\Services\TutupBukuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BelanjaNomorBuktiTriwulanTest extends TestCase
{
    use RefreshDatabase;

    public function test_posting_belanja_is_rejected_when_bku_balance_is_insufficient(): void
    {
        $owner = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $owner->id,
            'nama_sekolah' => 'SDN Saldo BKU',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 2,
        ]);
        $user = User::factory()->create(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(Permission::findOrCreate('input-belanja', 'web'));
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
        $korek = Korek::create([
            'kode' => '5.1.02.07',
            'singkat' => 'BARANG',
        ]);
        $belanja = Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-05-15',
            'no_bukti' => 'BUKTI-SALDO',
            'uraian' => 'Belanja saldo tidak cukup',
            'subtotal' => 150000,
            'ppn' => 15000,
            'pph' => 0,
            'transfer' => 165000,
            'kodeakun' => $korek->id,
            'anggaran_id' => $anggaran->id,
            'tw' => 2,
            'status' => Belanja::STATUS_DRAFT,
        ]);

        $this->actingAs($user)
            ->post(route('belanja.post', $belanja->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('belanjas', [
            'id' => $belanja->id,
            'status' => Belanja::STATUS_DRAFT,
        ]);
    }

    public function test_receipt_can_be_deleted_when_only_draft_belanja_exists_without_bku_row(): void
    {
        $owner = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $owner->id,
            'nama_sekolah' => 'SDN Penerimaan Draft',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 2,
        ]);
        $user = User::factory()->create(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(Permission::findOrCreate('kelola-anggaran', 'web'));
        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS Reguler',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);
        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Draft',
        ]);
        $korek = Korek::create([
            'kode' => '5.1.02.06',
            'singkat' => 'BARANG',
        ]);
        Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-12-26',
            'no_bukti' => 'BUKTI-DRAFT',
            'uraian' => 'Belanja belum posted',
            'subtotal' => 100000,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 100000,
            'kodeakun' => $korek->id,
            'anggaran_id' => $anggaran->id,
            'tw' => 2,
            'status' => Belanja::STATUS_DRAFT,
        ]);
        $this->actingAs($user);
        $penerimaan = Penerimaan::create([
            'tanggal' => '2026-12-26',
            'no_bukti' => 'TERIMA-26',
            'uraian' => 'Penerimaan dana',
            'nominal' => 500000,
            'anggaran_id' => $anggaran->id,
            'tw' => 2,
        ]);
        $bku = Bku::catat(
            $penerimaan->tanggal,
            $penerimaan->no_bukti,
            $penerimaan->uraian,
            $penerimaan->nominal,
            0,
            null,
            null,
            $anggaran->id,
            $penerimaan->id,
            2,
        );

        $this->delete(route('bku.destroy', $bku->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('penerimaans', ['id' => $penerimaan->id]);
    }

    public function test_npd_massal_also_creates_penerimaan_and_bku_entry(): void
    {
        $owner = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $owner->id,
            'nama_sekolah' => 'SDN NPD Penerimaan',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 2,
            'kode_surat' => '420.1/SD',
            'nomor_surat' => '1',
        ]);
        $user = User::factory()->create(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(Permission::findOrCreate('kelola-anggaran', 'web'));
        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS Reguler',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);
        $sekolah->update(['anggaran_id_aktif' => $anggaran->id]);

        $this->actingAs($user)
            ->post(route('npd.store_massal'), [
                'tanggal' => '2026-05-10',
                'no_bukti' => '001/NPD',
                'uraian' => 'Pencairan Dana NPD',
                'items' => [
                    [
                        'idbl' => 'KEGIATAN-1',
                        'kodeakun' => '5.1.02.01',
                        'pagu_hidden' => 1000000,
                        'realisasi_hidden' => 0,
                        'nama_rekening_hidden' => 'Belanja Barang',
                        'nominal' => '250.000',
                    ],
                    [
                        'idbl' => 'KEGIATAN-2',
                        'kodeakun' => '5.1.02.02',
                        'pagu_hidden' => 1000000,
                        'realisasi_hidden' => 0,
                        'nama_rekening_hidden' => 'Belanja Jasa',
                        'nominal' => '300.000',
                    ],
                ],
            ])
            ->assertRedirect(route('npd.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('penerimaans', [
            'no_bukti' => '001/NPD',
            'uraian' => 'Pencairan Dana NPD',
            'nominal' => 550000,
            'anggaran_id' => $anggaran->id,
            'tw' => 2,
        ]);
        $this->assertDatabaseHas('bkus', [
            'no_bukti' => '001/NPD',
            'uraian' => 'Pencairan Dana NPD',
            'debit' => 550000,
            'kredit' => 0,
            'anggaran_id' => $anggaran->id,
            'tw' => 2,
        ]);
    }

    public function test_deleting_npd_with_existing_belanja_returns_session_error(): void
    {
        $owner = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $owner->id,
            'nama_sekolah' => 'SDN NPD',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 2,
        ]);
        $user = User::factory()->create(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(Permission::findOrCreate('kelola-anggaran', 'web'));
        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS 2026',
            'nama_anggaran' => 'BOS Reguler 2026',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);
        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Uji',
        ]);
        $korek = Korek::create([
            'kode' => '5.1.02.04',
            'singkat' => 'BARANG',
        ]);
        $belanja = $this->createPostedBelanja($user, $rekanan, $anggaran, $korek, 2, 'BUKTI-NPD');
        $this->actingAs($user);
        Bku::catat(
            $belanja->tanggal,
            $belanja->no_bukti,
            $belanja->uraian,
            0,
            100000,
            $belanja->id,
            null,
            $anggaran->id,
            null,
            2,
        );

        Npd::create([
            'sekolah_id' => $sekolah->id,
            'surat_id' => null,
            'nomor_npd' => '001/NPD',
            'tanggal' => '2026-01-01',
            'idbl' => 1,
            'kodeakun' => $korek->kode,
            'uraian' => 'Pengajuan NPD',
            'nilai_npd' => 500000,
            'pagu_anggaran' => 1000000,
            'total_realisasi' => 0,
            'sisa_anggaran' => 1000000,
            'anggaran_id' => $anggaran->id,
            'status' => 'diajukan',
            'triwulan' => 2,
        ]);

        $this->actingAs($user)
            ->delete(route('npd.destroy_triwulan'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('belanjas', ['id' => $belanja->id]);
    }

    public function test_bku_actions_return_session_errors_after_quarter_is_closed(): void
    {
        $owner = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $owner->id,
            'nama_sekolah' => 'SDN Tutup Buku BKU',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 2,
        ]);
        $user = User::factory()->create(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(Permission::findOrCreate('input-belanja', 'web'));
        $user->givePermissionTo(Permission::findOrCreate('kelola-anggaran', 'web'));
        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS 2026',
            'nama_anggaran' => 'BOS Reguler 2026',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);
        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Uji',
        ]);
        $korek = Korek::create([
            'kode' => '5.1.02.03',
            'singkat' => 'BARANG',
        ]);
        $belanja = $this->createPostedBelanja($user, $rekanan, $anggaran, $korek, 2, 'BUKTI-BKU');
        $this->actingAs($user);

        $refEkskul = RefEkskul::create([
            'nama' => 'Pramuka',
            'rekanan_id' => $rekanan->id,
            'sekolah_id' => $sekolah->id,
        ]);
        SpjEkskul::create([
            'belanja_id' => $belanja->id,
            'rekanan_id' => $rekanan->id,
            'ref_ekskul_id' => $refEkskul->id,
            'tw' => 2,
            'jumlah_pertemuan' => 4,
            'honor' => 25000,
            'total_honor' => 100000,
            'pph_persen' => 0,
            'pph_nominal' => 0,
            'total_netto' => 100000,
        ]);
        $this->get(route('surat.index', $belanja->id))
            ->assertRedirect(route('ekskul.manage_details', $belanja->id));
        Bku::catat(
            $belanja->tanggal,
            $belanja->no_bukti,
            $belanja->uraian,
            0,
            100000,
            $belanja->id,
            null,
            $anggaran->id,
            null,
            2,
        );

        $penerimaan = Penerimaan::create([
            'tanggal' => '2026-04-01',
            'no_bukti' => 'TERIMA-1',
            'uraian' => 'Penerimaan dana',
            'nominal' => 500000,
            'anggaran_id' => $anggaran->id,
            'tw' => 2,
        ]);
        $bku = Bku::catat(
            $penerimaan->tanggal,
            $penerimaan->no_bukti,
            $penerimaan->uraian,
            $penerimaan->nominal,
            0,
            null,
            null,
            $anggaran->id,
            $penerimaan->id,
            2,
        );

        app(TutupBukuService::class)->close($anggaran->id, 2, $user->id);

        $this->get(route('bku.index', ['tw' => 2]))
            ->assertOk()
            ->assertSee(route('ekskul.manage_details', $belanja->id), false)
            ->assertDontSee(route('surat.index', $belanja->id), false);

        $this->actingAs($user)
            ->put(route('bku.unpost', $belanja->id))
            ->assertRedirect()
            ->assertSessionHas('error', 'Triwulan sudah tutup buku. Pembatalan posting tidak diperbolehkan.');

        $this->delete(route('bku.destroy', $bku->id))
            ->assertRedirect()
            ->assertSessionHas('error', 'Triwulan sudah tutup buku. Penghapusan BKU tidak diperbolehkan.');

        $this->put(route('penerimaan.update', $penerimaan->id), [
            'tanggal' => '2026-04-02',
            'no_bukti' => 'TERIMA-2',
            'uraian' => 'Penerimaan diperbarui',
            'nominal' => 600000,
        ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Triwulan sudah tutup buku. Perubahan penerimaan tidak diperbolehkan.');
    }

    public function test_receipt_number_cannot_be_changed_after_quarter_is_closed(): void
    {
        $owner = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $owner->id,
            'nama_sekolah' => 'SDN Tutup Buku',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 2,
        ]);
        $user = User::factory()->create(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(Permission::findOrCreate('input-belanja', 'web'));
        $user->givePermissionTo(Permission::findOrCreate('kelola-anggaran', 'web'));
        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS 2026',
            'nama_anggaran' => 'BOS Reguler 2026',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);
        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Uji',
        ]);
        $korek = Korek::create([
            'kode' => '5.1.02.02',
            'singkat' => 'BARANG',
        ]);
        $belanja = $this->createPostedBelanja($user, $rekanan, $anggaran, $korek, 2, 'BUKTI-TUTUP');

        app(TutupBukuService::class)->close($anggaran->id, 2, $user->id);

        $this->actingAs($user)
            ->patch(route('belanja.update-no-bukti', $belanja), [
                'no_bukti' => 'BUKTI-DIUBAH',
            ])
            ->assertRedirect(route('belanja.index'))
            ->assertSessionHas('error', 'Triwulan sudah tutup buku. Nomor bukti tidak dapat diubah.');

        $this->assertDatabaseHas('belanjas', [
            'id' => $belanja->id,
            'no_bukti' => 'BUKTI-TUTUP',
        ]);
    }

    public function test_only_posted_transactions_in_the_active_quarter_show_and_allow_receipt_number_editing(): void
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
        $user->givePermissionTo(Permission::findOrCreate('input-belanja', 'web'));
        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS 2026',
            'nama_anggaran' => 'BOS Reguler 2026',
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
        $belanjaNonaktif = $this->createPostedBelanja($user, $rekanan, $anggaran, $korek, 1, 'BUKTI-TW-1');
        $belanjaAktif = $this->createPostedBelanja($user, $rekanan, $anggaran, $korek, 2, 'BUKTI-TW-2');

        $this->actingAs($user)
            ->get(route('belanja.index', ['tw' => 1]))
            ->assertOk()
            ->assertSee('BUKTI-TW-1')
            ->assertDontSee('title="Ubah Nomor Bukti"', false);

        $this->get(route('belanja.index'))
            ->assertOk()
            ->assertSee('BUKTI-TW-2')
            ->assertSee('title="Ubah Nomor Bukti"', false);

        $this->patch(route('belanja.update-no-bukti', $belanjaNonaktif), [
            'no_bukti' => 'BUKTI-TW-1-DIUBAH',
        ])
            ->assertRedirect(route('belanja.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('belanjas', [
            'id' => $belanjaNonaktif->id,
            'no_bukti' => 'BUKTI-TW-1',
        ]);

        $this->patch(route('belanja.update-no-bukti', $belanjaAktif), [
            'no_bukti' => 'BUKTI-TW-2-DIUBAH',
        ])
            ->assertRedirect(route('belanja.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('belanjas', [
            'id' => $belanjaAktif->id,
            'no_bukti' => 'BUKTI-TW-2-DIUBAH',
        ]);
    }

    private function createPostedBelanja(
        User $user,
        Rekanan $rekanan,
        Anggaran $anggaran,
        Korek $korek,
        int $tw,
        string $noBukti,
    ): Belanja {
        return Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-01-15',
            'no_bukti' => $noBukti,
            'uraian' => 'Belanja uji',
            'subtotal' => 100000,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 100000,
            'kodeakun' => $korek->id,
            'anggaran_id' => $anggaran->id,
            'tw' => $tw,
            'status' => Belanja::STATUS_POSTED,
        ]);
    }
}
