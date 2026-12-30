<?php

namespace Tests\Feature;

use App\Exports\BarangTemplateExport;
use App\Jobs\ProcessBarangImport;
use App\Models\Barang;
use App\Models\BarangImportBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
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

    public function test_barang_search_supports_server_side_datatables_requests(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('view-anggaran', 'web'));
        $this->actingAs($user);

        Barang::create($this->barangAttributes('PULPEN-2026', 2026, 'Pulpen gel'));
        Barang::create($this->barangAttributes('PENSIL-2026', 2026, 'Pensil HB'));
        Barang::create($this->barangAttributes('PULPEN-2025', 2025, 'Pulpen tahun lalu'));

        $this->getJson(route('api.barang.search', [
            'draw' => 4,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Pulpen'],
            'order' => [['column' => 2, 'dir' => 'asc']],
            'tahun' => 2026,
        ]))
            ->assertOk()
            ->assertJsonPath('draw', 4)
            ->assertJsonPath('recordsTotal', 3)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.id_barang', 'PULPEN-2026');
    }

    public function test_bendahara_can_open_barang_search_without_finance_permissions(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('bendahara', 'web'));

        $this->actingAs($user)
            ->get(route('barang.index'))
            ->assertOk()
            ->assertSee('id="tabel-barang"', false)
            ->assertSee('serverSide: true')
            ->assertSee('dataTables.tailwindcss.min.js');
    }

    public function test_import_is_queued_and_status_is_available_without_waiting_for_processing(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);

        Queue::fake();
        Storage::fake('local');

        $this->from('/barang')
            ->post(route('barang.import'), [
                'tahun' => 2026,
                'file_import' => UploadedFile::fake()->createWithContent('barang.json', '{"data":[{"id_barang":"QUEUE-1"}]}'),
            ])
            ->assertRedirect('/barang')
            ->assertSessionHas('success');

        $batch = BarangImportBatch::latest()->firstOrFail();
        $this->assertSame('queued', $batch->status);
        $this->getJson(route('barang.import.status', $batch))
            ->assertOk()
            ->assertJsonPath('status', 'queued');

        Queue::assertPushed(ProcessBarangImport::class, fn (ProcessBarangImport $job) => $job->batchId === $batch->id
            && $job->tries === 3
            && $job->backoff === [60, 300]);
        $this->assertDatabaseCount('barangs', 0);

        Storage::disk('local')->delete($batch->file_path);
    }

    public function test_large_json_imports_in_chunks(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);

        $items = [];
        for ($number = 1; $number <= 501; $number++) {
            $items[] = [
                'id_barang' => 'JSON-'.$number,
                'kode_rekening' => '5.1.02',
                'nama_rekening' => 'Belanja Barang',
                'nama_barang' => str_repeat('Barang ', 30).$number,
                'satuan' => 'buah',
                'harga_barang' => 1000,
                'harga_minimal' => 900,
                'harga_maksimal' => 1100,
                'kode_belanja' => '5.1.02.01',
                'kategori' => 'Barang',
            ];
        }

        $this->from('/barang')
            ->post(route('barang.import'), [
                'tahun' => 2026,
                'file_import' => UploadedFile::fake()->createWithContent('barang.json', json_encode(['data' => $items])),
            ])
            ->assertRedirect('/barang')
            ->assertSessionHas('success');

        $this->assertDatabaseCount('barangs', 501);
        $this->assertDatabaseHas('barangs', ['id_barang' => 'JSON-501', 'tahun' => 2026]);
    }

    public function test_large_excel_imports_in_chunks(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);

        $spreadsheet = new Spreadsheet;
        $rows = [[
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
        ]];

        for ($number = 1; $number <= 501; $number++) {
            $rows[] = [
                'XLSX-'.$number,
                '5.1.02',
                'Belanja Barang',
                str_repeat('Barang ', 30).$number,
                'buah',
                1000,
                900,
                1100,
                '5.1.02.01',
                'Barang',
                false,
            ];
        }

        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'barang-import-');

        try {
            (new Xlsx($spreadsheet))->save($path);

            $file = UploadedFile::fake()->createWithContent('barang.xlsx', file_get_contents($path));

            $this->from('/barang')
                ->post(route('barang.import'), [
                    'tahun' => 2026,
                    'file_import' => $file,
                ])
                ->assertRedirect('/barang')
                ->assertSessionHas('success');

            $this->assertDatabaseCount('barangs', 501);
            $this->assertDatabaseHas('barangs', ['id_barang' => 'XLSX-501', 'tahun' => 2026]);
        } finally {
            $spreadsheet->disconnectWorksheets();
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_malformed_json_rolls_back_already_processed_chunks(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);

        $items = [];
        for ($number = 1; $number <= 500; $number++) {
            $items[] = [
                'id_barang' => 'ROLLBACK-'.$number,
                'kode_rekening' => '5.1.02',
                'nama_rekening' => 'Belanja Barang',
                'nama_barang' => 'Barang '.$number,
                'satuan' => 'buah',
                'harga_barang' => 1000,
                'harga_minimal' => 900,
                'harga_maksimal' => 1100,
                'kode_belanja' => '5.1.02.01',
                'kategori' => 'Barang',
            ];
        }

        $json = '{"data":['.implode(',', array_map(fn ($item) => json_encode($item), $items)).',invalid]}';

        $this->from('/barang')
            ->post(route('barang.import'), [
                'tahun' => 2026,
                'file_import' => UploadedFile::fake()->createWithContent('barang.json', $json),
            ])
            ->assertRedirect('/barang')
            ->assertSessionHas('error');

        $this->assertDatabaseCount('barangs', 0);
        $this->assertDatabaseHas('barang_import_batches', ['status' => 'failed']);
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
