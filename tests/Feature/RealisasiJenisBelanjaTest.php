<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Korek;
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
        $this->mock(RealisasiService::class, function ($mock) use ($anggaran, $items) {
            $mock->shouldReceive('getRekapRkas')
                ->times(3)
                ->with($anggaran->id, [1, 2, 3], true, 11)
                ->andReturn($items);
        });

        $this->actingAs($user)
            ->get(route('realisasi.jenis-belanja', ['periode' => ['tw1']]))
            ->assertOk()
            ->assertSee('Rekap Realisasi per Jenis Belanja')
            ->assertSee('OPERASIONAL')
            ->assertSee('MODAL PERALATAN DAN MESIN')
            ->assertSee('Export Excel');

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
            $this->assertSame(['MODAL PERALATAN DAN MESIN', 3000.0, 1000.0, 2000.0, 33.33333333333333], $rekapRows[0]);
            $this->assertSame(['OPERASIONAL', 1500.0, 500.0, 1000.0, 33.33333333333333], $rekapRows[1]);
            $this->assertSame('TOTAL KESELURUHAN', $rekapRows[2][0]);
            $this->assertCount(1, $sheets[1]->collection());
            $this->assertCount(2, $sheets[2]->collection());

            return true;
        });
    }

    private function rkasItem(Korek $korek, string $nama, float $anggaran, float $realisasi, float $volumeAnggaran, float $volumeRealisasi): Rkas
    {
        $item = new Rkas;
        $item->forceFill([
            'id' => random_int(1, 100000),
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
