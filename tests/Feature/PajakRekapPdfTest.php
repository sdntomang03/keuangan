<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PajakRekapPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_tax_recap_downloads_a_pdf_for_the_selected_period(): void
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
        Anggaran::create([
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS Reguler',
            'is_aktif' => true,
            'sekolah_id' => $sekolah->id,
        ]);

        $this->actingAs($user)
            ->get(route('pajak.rekap', ['periode' => 'tw2']))
            ->assertOk()
            ->assertSee(route('pajak.rekap.pdf', ['periode' => 'tw2']));

        $response = $this->get(route('pajak.rekap.pdf', ['periode' => 'tw2']))
            ->assertDownload('Rekap_Pajak_BOS_2026_tw2.pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }
}
