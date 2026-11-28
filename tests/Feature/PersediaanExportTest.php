<?php

namespace Tests\Feature;

use App\Exports\PersediaanExport;
use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\BelanjaRinci;
use App\Models\Korek;
use App\Models\Rekanan;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PersediaanExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_exports_overall_summary_and_filtered_rows_per_transaction(): void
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
        $anggaranLain = Anggaran::create([
            'tahun' => '2025',
            'singkatan' => 'BOS 2025',
            'nama_anggaran' => 'BOS Reguler 2025',
            'is_aktif' => false,
            'sekolah_id' => $sekolah->id,
        ]);
        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Uji',
        ]);
        $rekeningSatu = Korek::create([
            'kode' => '5.1.02.01',
            'uraian_singkat' => 'Belanja Barang',
        ]);
        $rekeningDua = Korek::create([
            'kode' => '5.1.02.02',
            'uraian_singkat' => 'Belanja Jasa',
        ]);

        $this->createBelanja($user, $rekanan, $anggaran, $rekeningSatu, '2026-01-10', 'BUKTI-1', 'posted', [
            ['Buku Tulis', 'Isi 38 lembar', 5, 100, 500],
        ]);
        $this->createBelanja($user, $rekanan, $anggaran, $rekeningSatu, '2026-01-20', 'BUKTI-2', 'posted', [
            ['Buku Tulis', 'Isi 38 lembar', 2, 150, 300],
        ]);
        $this->createBelanja($user, $rekanan, $anggaran, $rekeningSatu, '2026-02-01', 'BUKTI-FEBRUARI', 'posted', [
            ['Buku Tulis', 'Isi 38 lembar', 1, 200, 200],
        ]);
        $this->createBelanja($user, $rekanan, $anggaran, $rekeningDua, '2026-01-15', 'BUKTI-JASA', 'posted', [
            ['Jasa Cetak', 'Warna', 3, 1000, 3000],
        ]);
        $this->createBelanja($user, $rekanan, $anggaran, $rekeningSatu, '2026-01-15', 'BUKTI-DRAFT', 'draft', [
            ['Buku Tulis', 'Isi 38 lembar', 8, 100, 800],
        ]);
        $this->createBelanja($user, $rekanan, $anggaranLain, $rekeningSatu, '2026-01-15', 'BUKTI-ANGGARAN-LAIN', 'posted', [
            ['Buku Tulis', 'Isi 38 lembar', 10, 100, 1000],
        ]);

        $filters = [
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
            'korek' => [$rekeningSatu->id],
            'search' => 'Buku Tulis',
        ];

        $this->actingAs($user)
            ->get(route('persediaan.index'))
            ->assertOk()
            ->assertSee('Excel Rekap Keseluruhan')
            ->assertSee('Excel Per Belanja');

        Excel::fake();
        $this->get(route('persediaan.export', $filters + ['mode' => 'keseluruhan']))
            ->assertOk();
        Excel::assertDownloaded('laporan-persediaan-keseluruhan.xlsx', function (PersediaanExport $export) {
            $rows = $export->query()->get();

            $this->assertSame([
                'Kode Rekening',
                'Uraian Rekening',
                'Nama Barang',
                'Spesifikasi',
                'Total Volume',
                'Harga Rata-rata',
                'Total Bruto',
            ], $export->headings());
            $this->assertCount(1, $rows);
            $this->assertSame(7.0, (float) $rows[0]->total_volume);
            $this->assertSame(800.0, (float) $rows[0]->total_bruto);
            $this->assertEqualsWithDelta(800 / 7, (float) $rows[0]->harga_rata_rata, 0.000001);

            return true;
        });

        $this->get(route('persediaan.export', $filters + ['mode' => 'per_belanja']))
            ->assertOk();
        Excel::assertDownloaded('laporan-persediaan-per-belanja.xlsx', function (PersediaanExport $export) {
            $rows = $export->query()->get();

            $this->assertSame('Tanggal Belanja', $export->headings()[0]);
            $this->assertCount(2, $rows);
            $this->assertSame(['BUKTI-1', 'BUKTI-2'], $rows->pluck('belanja.no_bukti')->all());

            return true;
        });
    }

    private function createBelanja(
        User $user,
        Rekanan $rekanan,
        Anggaran $anggaran,
        Korek $rekening,
        string $tanggal,
        string $noBukti,
        string $status,
        array $items,
    ): void {
        $belanja = Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => $tanggal,
            'no_bukti' => $noBukti,
            'uraian' => 'Belanja uji',
            'subtotal' => array_sum(array_column($items, 4)),
            'ppn' => 0,
            'pph' => 0,
            'transfer' => array_sum(array_column($items, 4)),
            'kodeakun' => $rekening->id,
            'anggaran_id' => $anggaran->id,
            'status' => $status,
        ]);

        foreach ($items as $index => [$nama, $spesifikasi, $volume, $harga, $total]) {
            BelanjaRinci::create([
                'belanja_id' => $belanja->id,
                'idblrinci' => $noBukti.'-'.$index,
                'namakomponen' => $nama,
                'spek' => $spesifikasi,
                'harga_satuan' => $harga,
                'harga_penawaran' => $harga,
                'volume' => $volume,
                'bulan' => (int) substr($tanggal, 5, 2),
                'total_bruto' => $total,
            ]);
        }
    }
}
