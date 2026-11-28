<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class LaporanSpjPdfTest extends TestCase
{
    use RefreshDatabase;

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
