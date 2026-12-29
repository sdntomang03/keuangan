<?php

namespace Tests\Feature;

use App\Exports\BarangTemplateExport;
use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BarangYearManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_barang_search_filters_records_by_year_and_years_can_reuse_barang_ids(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));
        $this->actingAs($user);

        Barang::create($this->barangAttributes('ID-1', 2025, 'Barang tahun 2025'));
        Barang::create($this->barangAttributes('ID-1', 2026, 'Barang tahun 2026'));

        $this->getJson(route('api.barang.search', ['tahun' => 2025]))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.tahun', 2025)
            ->assertJsonPath('data.0.nama_barang', 'Barang tahun 2025');
    }

    public function test_bendahara_can_open_barang_search_without_finance_permissions(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('bendahara', 'web'));

        $this->actingAs($user)
            ->get(route('barang.index'))
            ->assertOk();
    }

    public function test_only_admin_can_download_template_and_delete_a_year_of_barang(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));
        $this->actingAs($user);

        $this->get(route('barang.template'))->assertForbidden();

        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);

        Excel::fake();
        $this->get(route('barang.template'))->assertOk();
        Excel::assertDownloaded('template_import_barang.xlsx', function (BarangTemplateExport $export): bool {
            $this->assertSame([
                'id_barang',
                'kode_rekening',
                'nama_rekening',
                'nama_barang',
                'satuan',
                'harga_barang',
                'harga_minimal',
                'harga_maksimal',
                'kode_belanja',
                'kategori',
                'digunakan_rkas',
            ], $export->headings());

            return true;
        });

        Barang::create($this->barangAttributes('ID-2025', 2025, 'Barang lama'));
        Barang::create($this->barangAttributes('ID-2026', 2026, 'Barang baru'));

        $this->from('/barang')
            ->delete(route('barang.destroy-year', ['tahun' => 2025]))
            ->assertRedirect('/barang');

        $this->assertDatabaseMissing('barangs', ['id_barang' => 'ID-2025', 'tahun' => 2025]);
        $this->assertDatabaseHas('barangs', ['id_barang' => 'ID-2026', 'tahun' => 2026]);
    }

    private function barangAttributes(string $id, int $tahun, string $nama): array
    {
        return [
            'id_barang' => $id,
            'tahun' => $tahun,
            'kode_rekening' => '5.1.02',
            'nama_rekening' => 'Belanja Barang',
            'nama_barang' => $nama,
            'satuan' => 'buah',
            'harga_barang' => 1000,
            'harga_minimal' => 900,
            'harga_maksimal' => 1100,
            'kode_belanja' => '5.1.02.01',
            'kategori' => 'Barang',
            'digunakan_rkas' => false,
        ];
    }
}
