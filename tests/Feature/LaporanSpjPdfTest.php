<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\Bku;
use App\Models\Korek;
use App\Models\Rekanan;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class LaporanSpjPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_laporan_spj_only_includes_expenses_posted_to_bku_in_the_active_quarter(): void
    {
        $user = User::factory()->create(['sekolah_id' => null]);
        $sekolah = Sekolah::create([
            'user_id' => $user->id,
            'nama_sekolah' => 'SDN Uji',
            'npsn' => '12345678',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 2,
            'kota' => 'Jakarta Barat',
        ]);
        $user->update(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));

        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS 2026',
            'nama_anggaran' => 'BOS Reguler 2026',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);
        $sekolah->update(['anggaran_id_aktif' => $anggaran->id]);

        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Uji',
        ]);
        $postedBelanja = Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-04-10',
            'no_bukti' => 'BUKTI-TW2',
            'uraian' => 'Belanja tercatat di BKU',
            'subtotal' => 100000,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 100000,
            'status' => 'posted',
            'anggaran_id' => $anggaran->id,
            'tw' => 2,
        ]);
        Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-04-11',
            'no_bukti' => 'BUKTI-DRAFT',
            'uraian' => 'Belanja belum dicatat di BKU',
            'subtotal' => 200000,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 200000,
            'status' => 'draft',
            'anggaran_id' => $anggaran->id,
            'tw' => 2,
        ]);
        $belanjaTwLain = Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-01-11',
            'no_bukti' => 'BUKTI-TW1',
            'uraian' => 'Belanja tercatat di BKU triwulan lain',
            'subtotal' => 300000,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 300000,
            'status' => 'posted',
            'anggaran_id' => $anggaran->id,
            'tw' => 1,
        ]);

        foreach ([
            [$postedBelanja, 2],
            [$belanjaTwLain, 1],
        ] as [$belanja, $tw]) {
            Bku::create([
                'no_urut' => $tw,
                'tanggal' => $belanja->tanggal,
                'no_bukti' => $belanja->no_bukti,
                'uraian' => $belanja->uraian,
                'debit' => 0,
                'kredit' => $belanja->subtotal,
                'belanja_id' => $belanja->id,
                'anggaran_id' => $anggaran->id,
                'user_id' => $user->id,
                'tw' => $tw,
            ]);
        }

        $response = $this->actingAs($user)->get(route('realisasi.spj.view'));

        $response->assertOk()
            ->assertSee('Belanja tercatat di BKU')
            ->assertDontSee('Belanja belum dicatat di BKU')
            ->assertDontSee('Belanja tercatat di BKU triwulan lain');
    }

    public function test_laporan_spj_filters_multiple_kode_rekening_in_web_and_pdf(): void
    {
        $user = User::factory()->create(['sekolah_id' => null]);
        $sekolah = Sekolah::create([
            'user_id' => $user->id,
            'nama_sekolah' => 'SDN Uji',
            'npsn' => '12345678',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 2,
            'kota' => 'Jakarta Barat',
        ]);
        $user->update(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));

        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS Reguler',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);
        $sekolah->update(['anggaran_id_aktif' => $anggaran->id]);
        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Uji',
        ]);
        $rekananLain = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Lain',
        ]);

        $kodeRekeningA = Korek::create([
            'kode' => '5.1.02.01',
            'singkat' => 'ATK',
            'ket' => 'Belanja ATK',
        ]);
        $kodeRekeningB = Korek::create([
            'kode' => '5.1.02.02',
            'singkat' => 'JASA',
            'ket' => 'Belanja Jasa',
        ]);
        $kodeRekeningC = Korek::create([
            'kode' => '5.1.02.03',
            'singkat' => 'CETAK',
            'ket' => 'Belanja Cetak',
        ]);

        foreach ([
            [$kodeRekeningA, 'Belanja ATK terpilih', $rekanan],
            [$kodeRekeningB, 'Belanja Jasa tidak terpilih', $rekanan],
            [$kodeRekeningC, 'Belanja Cetak terpilih', $rekananLain],
        ] as $index => [$korek, $uraian, $partner]) {
            $belanja = Belanja::create([
                'user_id' => $user->id,
                'rekanan_id' => $partner->id,
                'tanggal' => '2026-04-'.str_pad((string) ($index + 10), 2, '0', STR_PAD_LEFT),
                'no_bukti' => 'BUKTI-'.$index,
                'uraian' => $uraian,
                'subtotal' => 100000,
                'ppn' => 0,
                'pph' => 0,
                'transfer' => 100000,
                'status' => 'posted',
                'anggaran_id' => $anggaran->id,
                'kodeakun' => $korek->id,
                'tw' => 2,
            ]);
            Bku::create([
                'no_urut' => $index + 1,
                'tanggal' => $belanja->tanggal,
                'no_bukti' => $belanja->no_bukti,
                'uraian' => $belanja->uraian,
                'debit' => 0,
                'kredit' => $belanja->subtotal,
                'belanja_id' => $belanja->id,
                'anggaran_id' => $anggaran->id,
                'user_id' => $user->id,
                'tw' => 2,
            ]);
        }

        $allRekananResponse = $this->actingAs($user)->get(route('realisasi.spj.view'));
        $allRekananResponse->assertOk()
            ->assertViewHas('mappedData', function ($mappedData) {
                return count($mappedData) === 3;
            })
            ->assertViewHas('rekananDipilih', [])
            ->assertSee('name="rekanan_id[]" multiple', false)
            ->assertSee('Toko Uji')
            ->assertSee('Toko Lain');

        $filters = ['kodeakun' => [$kodeRekeningA->id, $kodeRekeningC->id]];
        $response = $this->actingAs($user)->get(route('realisasi.spj.view', $filters));

        $response->assertOk()
            ->assertSee('Filter Kode Rekening')
            ->assertSee('name="kodeakun[]"', false)
            ->assertViewHas('mappedData', function ($mappedData) {
                $uraian = array_column($mappedData, 'uraian');

                return $uraian === ['Belanja ATK terpilih', 'Belanja Cetak terpilih'];
            })
            ->assertSee(route('realisasi.spj.pdf', $filters))
            ->assertViewHas('kodeRekeningDipilih', [$kodeRekeningA->id, $kodeRekeningC->id]);

        $rekananFilters = $filters + ['rekanan_id' => [$rekananLain->id]];
        $rekananResponse = $this->get(route('realisasi.spj.view', $rekananFilters));
        $rekananResponse->assertOk()
            ->assertViewHas('mappedData', function ($mappedData) {
                return array_column($mappedData, 'uraian') === ['Belanja Cetak terpilih'];
            })
            ->assertViewHas('rekananDipilih', [(string) $rekananLain->id])
            ->assertSee(route('realisasi.spj.pdf', $rekananFilters));

        $multipleRekananFilters = $filters + ['rekanan_id' => [$rekanan->id, $rekananLain->id]];
        $multipleRekananResponse = $this->get(route('realisasi.spj.view', $multipleRekananFilters));
        $multipleRekananResponse->assertOk()
            ->assertViewHas('mappedData', function ($mappedData) {
                return array_column($mappedData, 'uraian') === ['Belanja ATK terpilih', 'Belanja Cetak terpilih'];
            })
            ->assertViewHas('rekananDipilih', [(string) $rekanan->id, (string) $rekananLain->id])
            ->assertSee(route('realisasi.spj.pdf', $multipleRekananFilters));

        $pdfResponse = $this->get(route('realisasi.spj.pdf', $filters))
            ->assertDownload('Laporan_SPJ_BOS_TW2.pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $filteredPdfResponse = $this->get(route('realisasi.spj.pdf', $multipleRekananFilters))
            ->assertDownload('Laporan_SPJ_BOS_TW2.pdf');
        $this->assertStringStartsWith('%PDF-', $filteredPdfResponse->getContent());
    }

    public function test_laporan_spj_downloads_a_formatted_pdf_for_the_active_budget(): void
    {
        $user = User::factory()->create(['sekolah_id' => null]);
        $sekolah = Sekolah::create([
            'user_id' => $user->id,
            'nama_sekolah' => 'SDN Uji',
            'npsn' => '12345678',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
            'triwulan_aktif' => 2,
            'kota' => 'Jakarta Barat',
        ]);
        $user->update(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));

        $anggaran = Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS 2026',
            'nama_anggaran' => 'BOS Reguler 2026',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);
        $sekolah->update(['anggaran_id_aktif' => $anggaran->id]);

        $response = $this->actingAs($user)->get(route('realisasi.spj.pdf'));

        $response->assertDownload('Laporan_SPJ_BOS 2026_TW2.pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }
}
