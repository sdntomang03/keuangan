<?php

namespace Tests\Feature;

use App\Models\Akb;
use App\Models\AkbRinci;
use App\Models\Anggaran;
use App\Models\Rkas;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RkasPdfExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_rkas_reports_download_pdf_files_for_the_active_budget(): void
    {
        $user = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $user->id,
            'nama_sekolah' => 'SDN Uji',
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '123',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '456',
            'nama_pengurus_barang' => 'Pengurus Barang',
            'nip_pengurus_barang' => '789',
        ]);
        $user->update(['sekolah_id' => $sekolah->id]);
        $user->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));

        $anggaran = Anggaran::create([
            'sekolah_id' => $sekolah->id,
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS Reguler',
            'is_aktif' => true,
        ]);

        Rkas::create([
            'idblrinci' => 'RKAS-PDF-TEST',
            'idbl' => 'KEGIATAN-PDF',
            'kodeakun' => 'REKENING-PDF',
            'namaakun' => '5.1.02 Belanja Barang',
            'namakomponen' => 'Komponen PDF Uji',
            'satuan' => 'Unit',
            'hargasatuan' => 1000,
            'totalharga' => 3000,
            'anggaran_id' => $anggaran->id,
        ]);
        $akb = Akb::create([
            'idblrinci' => 'RKAS-PDF-TEST',
            'anggaran_id' => $anggaran->id,
        ]);
        AkbRinci::create([
            'akb_id' => $akb->id,
            'idblrinci' => 'RKAS-PDF-TEST',
            'bulan' => 4,
            'nominal' => 3000,
            'volume' => 3,
            'anggaran_id' => $anggaran->id,
        ]);

        $this->actingAs($user)
            ->get(route('rkas.anggaran', ['tampilan' => 'triwulan']))
            ->assertOk()
            ->assertSee(route('rkas.anggaran.pdf', ['tampilan' => 'triwulan']));
        $this->get(route('rkas.rekap', ['tw' => '2']))
            ->assertOk()
            ->assertSee(route('rkas.rekap.pdf', ['tw' => '2']));

        $responses = [
            $this->get(route('rkas.anggaran.pdf', ['tampilan' => 'triwulan']))
                ->assertDownload('Rincian_Per_Korek_BOS_2026.pdf'),
            $this->get(route('rkas.rekap.pdf', ['tw' => '2']))
                ->assertDownload('Rekap_RKAS_BOS_2026_TW2.pdf'),
            $this->get(route('akb.rincian.pdf', [
                'filter_tw' => '2',
                'tampilan' => 'bulanan',
                'jenis_nilai' => 'nominal',
            ]))->assertDownload('Rincian_Per_Komponen_BOS_2026.pdf'),
        ];

        foreach ($responses as $response) {
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
    }
}
