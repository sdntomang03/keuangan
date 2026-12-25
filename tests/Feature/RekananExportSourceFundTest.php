<?php

namespace Tests\Feature;

use App\Exports\RekananMultipleSheetExport;
use App\Exports\SemuaRekananExport;
use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\BelanjaRinci;
use App\Models\Kegiatan;
use App\Models\Korek;
use App\Models\Rekanan;
use App\Models\Rkas;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as ExcelFacade;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RekananExportSourceFundTest extends TestCase
{
    use RefreshDatabase;

    public function test_rekanan_export_routes_pass_the_selected_quarter_or_year_to_each_sheet(): void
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
            'ket' => 'Belanja Barang',
            'singkat' => 'BARANG',
        ]);
        Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-04-15',
            'no_bukti' => 'BUKTI-TW2',
            'uraian' => 'Belanja uji',
            'subtotal' => 100000,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 100000,
            'status' => Belanja::STATUS_POSTED,
            'anggaran_id' => $anggaran->id,
            'kodeakun' => $korek->id,
            'tw' => 2,
        ]);
        $rekananLain = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Kedua',
        ]);
        Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekananLain->id,
            'tanggal' => '2026-05-15',
            'no_bukti' => 'BUKTI-TW2-LAIN',
            'uraian' => 'Belanja uji kedua',
            'subtotal' => 125000,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 125000,
            'status' => Belanja::STATUS_POSTED,
            'anggaran_id' => $anggaran->id,
            'kodeakun' => $korek->id,
            'tw' => 2,
        ]);

        ExcelFacade::fake();
        $this->actingAs($user)
            ->get(route('rekap.rekanan.export_detail', [$rekanan->id, 'tw' => 2]))
            ->assertOk();

        ExcelFacade::assertDownloaded('URK_Belanja_TOKO_UJI_TW_2.xlsx', function (RekananMultipleSheetExport $export) {
            $sheets = $export->sheets();
            $this->assertSame('REKAP BELANJA BOS TW 2 - TOKO UJI', $sheets[0]->headingText());
            $this->assertSame(['Sumber Dana : BOS'], $sheets[1]->headings()[6]);

            return true;
        });

        $this->get(route('rekap-rekanan.export-semua', ['tw' => 'semua']))
            ->assertOk();

        ExcelFacade::assertDownloaded('SELURUH_URK_REKANAN_SEMUA_TW.xlsx', function (SemuaRekananExport $export) {
            $sheets = $export->sheets();
            $this->assertCount(5, $sheets);
            $this->assertSame('REKAP SELURUH REKANAN', $sheets[0]->title());
            $this->assertSame(['NO', 'REKANAN', 'TANGGAL', 'NO. BUKTI', 'URAIAN', 'KODE REKENING', 'NILAI SPJ (Rp)', 'PPN (Rp)', 'PPH (Rp)', 'TRANSFER (Rp)'], $sheets[0]->headings());
            $this->assertCount(2, $sheets[0]->collection());
            $this->assertSame('REKAP BELANJA BOS TAHUN 2026 - TOKO UJI', $sheets[1]->headingText());
            $this->assertSame(['Sumber Dana : BOS'], $sheets[2]->headings()[6]);
            $this->assertSame('REKAP BELANJA BOS TAHUN 2026 - TOKO KEDUA', $sheets[3]->headingText());
            $this->assertSame(['Sumber Dana : BOS'], $sheets[4]->headings()[6]);

            return true;
        });

        $this->get(route('rekap-rekanan.export-semua', ['tw' => 2]))
            ->assertOk();

        ExcelFacade::assertDownloaded('SELURUH_URK_REKANAN_TW_2.xlsx', function (SemuaRekananExport $export) {
            $sheets = $export->sheets();
            $this->assertCount(5, $sheets);
            $this->assertSame('REKAP SELURUH REKANAN', $sheets[0]->title());
            $this->assertSame(['NO', 'REKANAN', 'TANGGAL', 'NO. BUKTI', 'URAIAN', 'KODE REKENING', 'NILAI SPJ (Rp)', 'PPN (Rp)', 'PPH (Rp)', 'TRANSFER (Rp)'], $sheets[0]->headings());
            $this->assertSame('REKAP BELANJA BOS TW 2 - TOKO UJI', $sheets[1]->headingText());
            $this->assertSame('REKAP BELANJA BOS TW 2 - TOKO KEDUA', $sheets[3]->headingText());
            $this->assertNotSame($sheets[1]->title(), $sheets[3]->title());

            return true;
        });
    }

    public function test_rekanan_exports_show_fund_and_quarter_or_year_in_excel_titles(): void
    {
        $anggaran = new Anggaran([
            'tahun' => '2026',
            'singkatan' => 'BOS',
        ]);
        $rekanan = new Rekanan([
            'nama_rekanan' => 'Toko Uji',
            'nama_bank' => 'Bank Uji',
            'no_rekening' => '001234',
            'npwp' => '00.000.000.0-000.000',
        ]);
        $korek = new Korek([
            'singkat' => 'BARANG',
            'ket' => 'Belanja Barang',
        ]);
        $belanja = new Belanja([
            'tanggal' => '2026-04-15',
            'no_bukti' => 'BUKTI-1',
            'uraian' => 'Belanja uji',
            'subtotal' => 100000,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 100000,
        ]);

        $kegiatan = new Kegiatan;
        $kegiatan->forceFill(['namagiat' => 'Kegiatan Uji']);
        $rkas = new Rkas;
        $rkas->setRelation('kegiatan', $kegiatan);
        $rkas->setRelation('korek', $korek);
        $rinci = new BelanjaRinci([
            'namakomponen' => 'Kertas',
            'spek' => 'A4',
            'volume' => 2,
            'harga_satuan' => 50000,
            'harga_penawaran' => 50000,
            'satuan' => 'Rim',
        ]);
        $rinci->setRelation('rkas', $rkas);

        $belanja->setRelation('anggaran', $anggaran);
        $belanja->setRelation('korek', $korek);
        $belanja->setRelation('rekanan', $rekanan);
        $belanja->setRelation('rincis', new Collection([$rinci]));
        $belanja->setRelation('pajaks', new Collection);
        $belanja->setRelation('surats', new Collection);
        $rekanan->setRelation('belanjas', new Collection([$belanja]));

        $quarterWorkbook = $this->loadWorkbook(ExcelFacade::raw(
            new RekananMultipleSheetExport(new Collection([$belanja]), $rekanan, $anggaran, '2'),
            Excel::XLSX
        ));
        try {
            $this->assertSame('REKAP BELANJA BOS TW 2 - TOKO UJI', $quarterWorkbook->getSheet(0)->getCell('A1')->getValue());
            $this->assertSame('Sumber Dana : BOS', $quarterWorkbook->getSheet(1)->getCell('A7')->getValue());
            $this->assertSame('NO', $quarterWorkbook->getSheet(1)->getCell('A10')->getValue());
        } finally {
            $quarterWorkbook->disconnectWorksheets();
        }

        $yearWorkbook = $this->loadWorkbook(ExcelFacade::raw(
            new SemuaRekananExport(new Collection([$rekanan]), $anggaran, 'semua'),
            Excel::XLSX
        ));
        try {
            $this->assertSame('REKAP BELANJA BOS TAHUN 2026 - SELURUH REKANAN', $yearWorkbook->getSheet(0)->getCell('A1')->getValue());
            $this->assertSame(100000.0, (float) $yearWorkbook->getSheet(0)->getCell('G6')->getValue());
            $this->assertSame(100000.0, (float) $yearWorkbook->getSheet(0)->getCell('J6')->getValue());
            $this->assertSame('REKAP BELANJA BOS TAHUN 2026 - TOKO UJI', $yearWorkbook->getSheet(1)->getCell('A1')->getValue());
            $this->assertSame('Sumber Dana : BOS', $yearWorkbook->getSheet(2)->getCell('A7')->getValue());
        } finally {
            $yearWorkbook->disconnectWorksheets();
        }
    }

    private function loadWorkbook(string $xlsx): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'rekanan-export-');
        if ($path === false) {
            $this->fail('Unable to create a temporary workbook file.');
        }

        try {
            file_put_contents($path, $xlsx);

            return IOFactory::load($path);
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }
}
