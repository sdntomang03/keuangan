<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\BelanjaRinci;
use App\Models\Korek;
use App\Models\Rekanan;
use App\Models\Rkas;
use App\Models\Sekolah;
use App\Models\User;
use App\Services\RealisasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RealisasiJenisBelanjaTest extends TestCase
{
    use RefreshDatabase;

    public function test_rekap_table_and_excel_export_follow_selected_period(): void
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

        $rekeningOperasional = Korek::create([
            'kode' => '5.1.02.01',
            'uraian_singkat' => 'Belanja Barang Operasional',
            'jenis_belanja' => 'Operasional',
        ]);
        $rekeningMesin = Korek::create([
            'kode' => '5.2.02.01',
            'uraian_singkat' => 'Belanja Modal Mesin',
            'jenis_belanja' => 'Modal Peralatan dan Mesin',
        ]);
        $items = collect([
            $this->rkasItem($rekeningOperasional, 'Kertas HVS', 500, 200, 5, 2),
            $this->rkasItem($rekeningOperasional, 'Tinta Printer', 1000, 300, 10, 3),
            $this->rkasItem($rekeningMesin, 'Printer', 3000, 1000, 1, 1),
        ]);
        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Uji',
        ]);
        foreach ($items as $index => $item) {
            $tanggal = '2026-01-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            $belanja = Belanja::create([
                'user_id' => $user->id,
                'rekanan_id' => $rekanan->id,
                'tanggal' => $tanggal,
                'no_bukti' => 'BUKTI-'.($index + 1),
                'uraian' => 'Belanja uji',
                'subtotal' => $item->total_realisasi,
                'ppn' => 0,
                'pph' => 0,
                'transfer' => $item->total_realisasi,
                'kodeakun' => $item->kodeakun,
                'anggaran_id' => $anggaran->id,
                'status' => 'posted',
            ]);
            BelanjaRinci::create([
                'belanja_id' => $belanja->id,
                'idblrinci' => $item->idblrinci,
                'namakomponen' => $item->namakomponen,
                'spek' => $item->spek,
                'harga_satuan' => $item->hargasatuan,
                'harga_penawaran' => $item->hargasatuan,
                'volume' => $item->volume_realisasi,
                'bulan' => 1,
                'total_bruto' => $item->total_realisasi,
            ]);
        }
        $this->mock(RealisasiService::class, function ($mock) use ($anggaran, $items) {
            $mock->shouldReceive('getRekapRkas')
                ->times(2)
                ->with($anggaran->id, [1, 2, 3])
                ->andReturn($items);
            $mock->shouldReceive('getRekapRkas')
                ->times(6)
                ->with($anggaran->id, [1, 2, 3], true, 11)
                ->andReturn($items);
        });

        $this->actingAs($user)
            ->get(route('realisasi.jenis-belanja', ['periode' => ['tw1']]))
            ->assertOk()
            ->assertSee('Rekap Realisasi per Jenis Belanja')
            ->assertSee('OPERASIONAL')
            ->assertSee('MODAL PERALATAN DAN MESIN')
            ->assertSee('Export Excel')
            ->assertSee(route('realisasi.jenis-belanja.pdf', ['periode' => ['tw1']]));

        $this->get(route('realisasi.komponen', ['periode' => ['tw1']]))
            ->assertOk()
            ->assertSee(route('realisasi.komponen.pdf', ['periode' => ['tw1']]));
        $this->get(route('realisasi.korek', ['periode' => ['tw1']]))
            ->assertOk()
            ->assertSee(route('realisasi.korek.pdf', ['periode' => ['tw1']]));

        foreach ([
            ['realisasi.komponen.pdf', 'Realisasi_Per_Komponen_BOS_2026_TW_1.pdf'],
            ['realisasi.korek.pdf', 'Realisasi_Per_Korek_BOS_2026_TW_1.pdf'],
            ['realisasi.jenis-belanja.pdf', 'Realisasi_Per_Jenis_Belanja_BOS_2026_TW_1.pdf'],
        ] as [$route, $filename]) {
            $pdfResponse = $this->get(route($route, ['periode' => ['tw1']]))
                ->assertDownload($filename);
            $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
        }

        $this->get(route('realisasi.jenis-belanja.export', ['periode' => ['tw1']]))
            ->assertDownload('Realisasi_Jenis_Belanja_TW_1.xlsx');

        Excel::fake();
        $this->get(route('realisasi.jenis-belanja.export', ['periode' => ['tw1']]))
            ->assertOk();

        Excel::assertDownloaded('Realisasi_Jenis_Belanja_TW_1.xlsx', function ($export) {
            $sheets = $export->sheets();
            $rekapRows = $sheets[0]->collection();

            $this->assertCount(3, $sheets);
            $this->assertSame('Rekap Jenis Belanja', $sheets[0]->title());
            $this->assertSame('MODAL PERALATAN DAN MESIN', $sheets[1]->title());
            $this->assertSame('OPERASIONAL', $sheets[2]->title());
            $this->assertSame(30, $sheets[1]->columnWidths()['G']);
            $this->assertSame(28, $sheets[0]->columnWidths()['A']);
            $detailWorksheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
            $detailWorksheet->fromArray([['Judul'], ['Info'], ['Header'], ['Data']]);
            $detailStyles = $sheets[1]->styles($detailWorksheet);
            $this->assertTrue($detailStyles['A3:N3']['alignment']['wrapText']);
            $this->assertSame('A4', $detailWorksheet->getFreezePane());
            $this->assertSame('A3:N4', $detailWorksheet->getAutoFilter()->getRange());
            $recapWorksheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
            $recapWorksheet->fromArray([['Judul'], ['Info'], ['Header'], ['Total']]);
            $recapStyles = $sheets[0]->styles($recapWorksheet);
            $this->assertSame('FFFFFF', $recapStyles['A3:E3']['font']['color']['rgb']);
            $this->assertSame('A4', $recapWorksheet->getFreezePane());
            $this->assertSame('', $recapWorksheet->getAutoFilter()->getRange());
            $this->assertSame('Pagu Anggaran (Rp)', $sheets[0]->headings()[2][1]);
            $this->assertSame('Pagu (Rp)', $sheets[1]->headings()[2][10]);
            $this->assertSame(['MODAL PERALATAN DAN MESIN', 3000.0, 1000.0, 2000.0, 33.33333333333333], $rekapRows[0]);
            $this->assertSame(['OPERASIONAL', 1500.0, 500.0, 1000.0, 33.33333333333333], $rekapRows[1]);
            $this->assertSame('TOTAL KESELURUHAN', $rekapRows[2][0]);
            $this->assertCount(1, $sheets[1]->collection());
            $this->assertCount(2, $sheets[2]->collection());
            $detailRow = $sheets[1]->map($sheets[1]->collection()->first());
            $this->assertSame('03/01/2026', $detailRow[0]);
            $this->assertSame('BUKTI-3', $detailRow[1]);
            $this->assertSame('Toko Uji', $detailRow[2]);

            return true;
        });
    }

    private function rkasItem(Korek $korek, string $nama, float $anggaran, float $realisasi, float $volumeAnggaran, float $volumeRealisasi): Rkas
    {
        $item = new Rkas;
        $item->forceFill([
            'id' => random_int(1, 100000),
            'idblrinci' => 'RINCI-'.$korek->id.'-'.$nama,
            'kodeakun' => $korek->id,
            'namakomponen' => $nama,
            'spek' => 'Spesifikasi '.$nama,
            'satuan' => 'UNIT',
            'hargasatuan' => 100,
            'koefisien' => '1',
            'total_volume_anggaran' => $volumeAnggaran,
            'volume_realisasi' => $volumeRealisasi,
            'total_anggaran' => $anggaran,
            'total_realisasi' => $realisasi,
        ]);
        $item->setRelation('korek', $korek);

        return $item;
    }
}
