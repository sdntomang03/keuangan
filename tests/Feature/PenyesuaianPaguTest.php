<?php

namespace Tests\Feature;

use App\Exports\PaguTriwulanExport;
use App\Models\Akb;
use App\Models\AkbRinci;
use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\BelanjaRinci;
use App\Models\Kegiatan;
use App\Models\Korek;
use App\Models\PenyesuaianPagu;
use App\Models\PenyesuaianPaguBulanan;
use App\Models\PenyesuaianPaguRinci;
use App\Models\Rekanan;
use App\Models\Rkas;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PenyesuaianPaguTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_october_to_november_volume_shift_persists_successfully(): void
    {
        $user = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $user->id,
            'nama_sekolah' => 'Sekolah Uji',
            'nama_kepala_sekolah' => 'Kepala',
            'nip_kepala_sekolah' => '1',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '2',
            'nama_pengurus_barang' => 'Pengurus',
            'nip_pengurus_barang' => '3',
            'triwulan_aktif' => 4,
        ]);
        $user->update(['sekolah_id' => $sekolah->id]);
        $anggaran = Anggaran::create([
            'sekolah_id' => $sekolah->id,
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS 2026',
            'is_aktif' => true,
        ]);
        $kegiatan = Kegiatan::create([
            'idbl' => 'KEG-INTERNET',
            'kodegiat' => '01',
            'namagiat' => 'Kegiatan Internet',
        ]);
        $rkas = Rkas::create([
            'idblrinci' => 'KOMP-INTERNET',
            'idbl' => $kegiatan->idbl,
            'namakomponen' => 'Internet',
            'satuan' => 'Bulan',
            'hargasatuan' => 100,
            'totalharga' => 500,
            'totalpajak' => 0,
            'anggaran_id' => $anggaran->id,
        ]);
        $akb = Akb::create([
            'idblrinci' => $rkas->idblrinci,
            'anggaran_id' => $anggaran->id,
            'bulan10' => 500,
        ]);
        AkbRinci::create([
            'akb_id' => $akb->id,
            'idblrinci' => $rkas->idblrinci,
            'anggaran_id' => $anggaran->id,
            'bulan' => 10,
            'volume' => 5,
            'nominal' => 500,
        ]);

        Permission::findOrCreate('view-anggaran', 'web');
        Permission::findOrCreate('kelola-anggaran', 'web');
        $user->givePermissionTo(['view-anggaran', 'kelola-anggaran']);
        $this->actingAs($user);

        $this->get(route('rkas.penyesuaian-pagu'))
            ->assertOk()
            ->assertSee('Belum ditentukan');
        $this->post(route('rkas.penyesuaian-pagu.proses'), [
            'tw' => [4],
            'komponen' => [$rkas->id],
        ])->assertSessionHasErrors('jenis');
        $this->post(route('rkas.penyesuaian-pagu.jenis'), [
            'jenis_penyesuaian_pagu' => 'perubahan',
        ])->assertRedirect(route('rkas.penyesuaian-pagu'))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('anggarans', [
            'id' => $anggaran->id,
            'jenis_penyesuaian_pagu' => 'perubahan',
        ]);
        $this->get(route('rkas.penyesuaian-pagu'))
            ->assertOk()
            ->assertSee('value="perubahan" selected', false)
            ->assertDontSee('name="jenis"', false);

        $this->post(route('rkas.penyesuaian-pagu.proses'), [
            'tw' => [4],
            'komponen' => [$rkas->id],
        ])
            ->assertOk()
            ->assertSee('action="'.route('rkas.penyesuaian-pagu.simpan').'" method="POST"', false)
            ->assertSee('Jenis Perubahan.')
            ->assertSee('Batas minimum pagu direkap per triwulan, bukan per bulan.')
            ->assertSee('name="volume['.$rkas->id.'][10]"', false)
            ->assertSee('name="volume['.$rkas->id.'][11]"', false);

        $volume = array_fill(1, 12, 0);
        $volume[10] = 3;
        $volume[11] = 1;

        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Internet Uji',
        ]);
        $belanja = Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-10-10',
            'no_bukti' => 'INTERNET-1',
            'uraian' => 'Realisasi internet',
            'subtotal' => 450,
            'ppn' => 0,
            'pph' => 0,
            'transfer' => 450,
            'status' => Belanja::STATUS_POSTED,
            'anggaran_id' => $anggaran->id,
        ]);
        $realisasi = BelanjaRinci::create([
            'belanja_id' => $belanja->id,
            'idblrinci' => $rkas->idblrinci,
            'namakomponen' => $rkas->namakomponen,
            'harga_satuan' => 450,
            'volume' => 1,
            'bulan' => 10,
            'total_bruto' => 450,
        ]);

        $this->post(route('rkas.penyesuaian-pagu.simpan'), [
            'tw' => [4],
            'komponen' => [$rkas->id],
            'volume' => [$rkas->id => $volume],
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('penyesuaian_pagus', [
            'anggaran_id' => $anggaran->id,
            'jenis' => 'perubahan',
        ]);
        $this->assertDatabaseCount('penyesuaian_pagu_rincis', 2);
        $this->assertDatabaseHas('penyesuaian_pagu_rincis', [
            'idblrinci' => $rkas->idblrinci,
            'bulan' => 10,
            'volume_awal' => 4,
            'volume_setelah' => 3,
            'volume_selisih' => 1,
        ]);
        $this->assertDatabaseHas('penyesuaian_pagu_rincis', [
            'idblrinci' => $rkas->idblrinci,
            'bulan' => 11,
            'volume_awal' => 0,
            'volume_setelah' => 1,
            'volume_selisih' => -1,
        ]);
        $this->assertDatabaseCount('penyesuaian_pagu_bulanans', 12);
        $this->assertDatabaseHas('penyesuaian_pagu_bulanans', [
            'idblrinci' => $rkas->idblrinci,
            'bulan' => 10,
            'qty_awal' => 5,
            'qty_akhir' => 4,
            'pagu_awal' => 500,
            'pagu_akhir' => 400,
        ]);
        $this->assertDatabaseHas('penyesuaian_pagu_bulanans', [
            'idblrinci' => $rkas->idblrinci,
            'bulan' => 11,
            'qty_awal' => 0,
            'qty_akhir' => 1,
            'pagu_awal' => 0,
            'pagu_akhir' => 100,
        ]);
        $this->assertSame(450.0, (float) BelanjaRinci::query()
            ->whereKey($realisasi->id)
            ->value('total_bruto'));

        PenyesuaianPagu::query()->where('anggaran_id', $anggaran->id)->delete();
        $this->assertDatabaseCount('penyesuaian_pagu_rincis', 0);
        $this->assertDatabaseCount('penyesuaian_pagu_bulanans', 0);

        $failSecondMonthlyRinci = true;
        PenyesuaianPaguRinci::creating(function (PenyesuaianPaguRinci $rinci) use (&$failSecondMonthlyRinci) {
            if ($failSecondMonthlyRinci && $rinci->bulan === 11) {
                $failSecondMonthlyRinci = false;
                throw new \Illuminate\Database\QueryException(
                    'sqlite',
                    'insert into penyesuaian_pagu_rincis',
                    [],
                    new \PDOException('Simulated monthly detail write failure')
                );
            }
        });
        $this->from(route('rkas.penyesuaian-pagu.proses'))
            ->post(route('rkas.penyesuaian-pagu.simpan'), [
                'jenis' => 'perubahan',
                'tw' => [4],
                'komponen' => [$rkas->id],
                'volume' => [$rkas->id => $volume],
            ])->assertRedirect(route('rkas.penyesuaian-pagu.proses'))
            ->assertSessionHasErrors('save')
            ->assertSessionHas('error');
        $this->assertDatabaseCount('penyesuaian_pagus', 0);
        $this->assertDatabaseCount('penyesuaian_pagu_rincis', 0);
        $this->assertDatabaseCount('penyesuaian_pagu_bulanans', 0);
        $this->get('/rkas/penyesuaian-pagu/proses')
            ->assertOk()
            ->assertSee('Gagal menyimpan penyesuaian. Tidak ada perubahan yang disimpan')
            ->assertSee('value="3"', false)
            ->assertSee('value="1"', false);
    }

    public function test_bulk_delete_can_remove_selected_components_or_all_components_in_a_quarter(): void
    {
        $user = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $user->id,
            'nama_sekolah' => 'Sekolah Uji',
            'nama_kepala_sekolah' => 'Kepala',
            'nip_kepala_sekolah' => '1',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '2',
            'nama_pengurus_barang' => 'Pengurus',
            'nip_pengurus_barang' => '3',
            'triwulan_aktif' => 3,
        ]);
        $user->update(['sekolah_id' => $sekolah->id]);
        $anggaran = Anggaran::create([
            'sekolah_id' => $sekolah->id,
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS 2026',
            'is_aktif' => true,
        ]);

        Permission::findOrCreate('view-anggaran', 'web');
        Permission::findOrCreate('kelola-anggaran', 'web');
        $user->givePermissionTo(['view-anggaran', 'kelola-anggaran']);
        $this->actingAs($user);

        $headerTw3 = PenyesuaianPagu::create([
            'anggaran_id' => $anggaran->id,
            'user_id' => $user->id,
            'jenis' => 'pergeseran',
            'tw' => 3,
        ]);
        $headerTw2 = PenyesuaianPagu::create([
            'anggaran_id' => $anggaran->id,
            'user_id' => $user->id,
            'jenis' => 'perubahan',
            'tw' => 2,
        ]);

        foreach ([
            [$headerTw3, 'BULK-A'],
            [$headerTw3, 'BULK-B'],
            [$headerTw3, 'BULK-C'],
            [$headerTw2, 'BULK-TW2'],
        ] as [$header, $idblrinci]) {
            PenyesuaianPaguRinci::create([
                'penyesuaian_pagu_id' => $header->id,
                'idblrinci' => $idblrinci,
                'namakomponen' => $idblrinci,
                'satuan' => 'Unit',
                'bulan' => 1,
                'harga_satuan' => 100,
                'volume_awal' => 2,
                'volume_setelah' => 1,
                'volume_selisih' => 1,
                'nominal_selisih' => 100,
                'nominal_ppn' => 0,
                'pagu_dapat_digeser' => 100,
            ]);

            foreach (range(1, 12) as $bulan) {
                PenyesuaianPaguBulanan::create([
                    'penyesuaian_pagu_id' => $header->id,
                    'idblrinci' => $idblrinci,
                    'namakomponen' => $idblrinci,
                    'satuan' => 'Unit',
                    'bulan' => $bulan,
                    'qty_awal' => 2,
                    'qty_akhir' => 1,
                    'pagu_awal' => 200,
                    'pagu_akhir' => 100,
                    'harga_satuan' => 100,
                ]);
            }
        }

        $this->get(route('rkas.penyesuaian-pagu.daftar', ['tw' => 3]))
            ->assertOk()
            ->assertSee('Hapus yang dipilih')
            ->assertSee('Hapus semua pada triwulan')
            ->assertSee('name="idblrinci[]" value="BULK-A"', false);

        $this->delete(route('rkas.penyesuaian-pagu.komponen.bulk-destroy'), [
            'tw' => 3,
            'idblrinci' => ['BULK-A', 'BULK-TW2'],
        ])->assertRedirect(route('rkas.penyesuaian-pagu.daftar', ['tw' => 3]))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('penyesuaian_pagu_rincis', ['idblrinci' => 'BULK-A']);
        $this->assertDatabaseHas('penyesuaian_pagu_rincis', ['idblrinci' => 'BULK-TW2']);

        $this->delete(route('rkas.penyesuaian-pagu.komponen.bulk-destroy'), [
            'tw' => 3,
            'idblrinci' => ['BULK-A', 'BULK-B'],
        ])->assertRedirect(route('rkas.penyesuaian-pagu.daftar', ['tw' => 3]))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('penyesuaian_pagu_rincis', ['idblrinci' => 'BULK-A']);
        $this->assertDatabaseMissing('penyesuaian_pagu_rincis', ['idblrinci' => 'BULK-B']);
        $this->assertDatabaseHas('penyesuaian_pagu_rincis', ['idblrinci' => 'BULK-C']);
        $this->assertDatabaseHas('penyesuaian_pagus', ['id' => $headerTw3->id]);
        $this->assertDatabaseCount('penyesuaian_pagu_bulanans', 24);

        $this->delete(route('rkas.penyesuaian-pagu.komponen.bulk-destroy'), [
            'tw' => 3,
            'hapus_semua' => 1,
        ])->assertRedirect(route('rkas.penyesuaian-pagu.daftar', ['tw' => 3]))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('penyesuaian_pagu_rincis', ['idblrinci' => 'BULK-C']);
        $this->assertDatabaseMissing('penyesuaian_pagus', ['id' => $headerTw3->id]);
        $this->assertDatabaseHas('penyesuaian_pagu_rincis', ['idblrinci' => 'BULK-TW2']);
        $this->assertDatabaseHas('penyesuaian_pagus', ['id' => $headerTw2->id]);
        $this->assertDatabaseCount('penyesuaian_pagu_bulanans', 12);
    }

    public function test_selected_components_show_available_monthly_volume_and_12_percent_tax_basis(): void
    {
        $user = User::factory()->create();
        $sekolah = Sekolah::create([
            'user_id' => $user->id,
            'nama_sekolah' => 'Sekolah Uji',
            'nama_kepala_sekolah' => 'Kepala',
            'nip_kepala_sekolah' => '1',
            'nama_bendahara' => 'Bendahara',
            'nip_bendahara' => '2',
            'nama_pengurus_barang' => 'Pengurus',
            'nip_pengurus_barang' => '3',
            'triwulan_aktif' => 3,
        ]);
        $user->update(['sekolah_id' => $sekolah->id]);

        $anggaran = Anggaran::create([
            'sekolah_id' => $sekolah->id,
            'tahun' => '2026',
            'singkatan' => 'BOS',
            'nama_anggaran' => 'BOS 2026',
            'is_aktif' => true,
            'jenis_penyesuaian_pagu' => 'pergeseran',
        ]);
        $kegiatan = Kegiatan::create([
            'idbl' => 'KEG-1',
            'kodegiat' => '01',
            'namagiat' => 'Kegiatan Uji',
        ]);
        $korek = Korek::create([
            'kode' => '5.1.1',
            'ket' => 'Belanja Barang Panjang',
            'singkat' => 'BARANG',
        ]);
        $rkas = Rkas::create([
            'idblrinci' => 'KOMP-1',
            'idbl' => $kegiatan->idbl,
            'kodeakun' => $korek->id,
            'namakomponen' => 'Komponen Uji',
            'keterangan' => 'ATK untuk kelas',
            'satuan' => 'Unit',
            'hargasatuan' => 100,
            'totalharga' => 800,
            'totalpajak' => 5,
            'anggaran_id' => $anggaran->id,
        ]);
        $akb = Akb::create([
            'idblrinci' => $rkas->idblrinci,
            'anggaran_id' => $anggaran->id,
            'bulan9' => 400,
        ]);
        foreach ([[1, 5, 500], [2, 3, 300], [7, 4, 400]] as [$bulan, $volume, $nominal]) {
            AkbRinci::create([
                'akb_id' => $akb->id,
                'idblrinci' => $rkas->idblrinci,
                'anggaran_id' => $anggaran->id,
                'bulan' => $bulan,
                'volume' => $volume,
                'nominal' => $nominal,
            ]);
        }

        $rkasTanpaPpn = Rkas::create([
            'idblrinci' => 'KOMP-2',
            'idbl' => $kegiatan->idbl,
            'namakomponen' => 'Komponen Tanpa PPN',
            'keterangan' => 'Operasional sekolah',
            'satuan' => 'Unit',
            'hargasatuan' => 100,
            'totalharga' => 400,
            'totalpajak' => 0,
            'anggaran_id' => $anggaran->id,
        ]);
        $akbTanpaPpn = Akb::create([
            'idblrinci' => $rkasTanpaPpn->idblrinci,
            'anggaran_id' => $anggaran->id,
        ]);
        AkbRinci::create([
            'akb_id' => $akbTanpaPpn->id,
            'idblrinci' => $rkasTanpaPpn->idblrinci,
            'anggaran_id' => $anggaran->id,
            'bulan' => 1,
            'volume' => 4,
            'nominal' => 400,
        ]);

        $kegiatanLain = Kegiatan::create([
            'idbl' => 'KEG-2',
            'kodegiat' => '02',
            'namagiat' => 'Kegiatan Lain',
        ]);
        $rkasKegiatanLain = Rkas::create([
            'idblrinci' => 'KOMP-3',
            'idbl' => $kegiatanLain->idbl,
            'namakomponen' => 'Komponen Kegiatan Lain',
            'keterangan' => 'ATK kegiatan lain',
            'satuan' => 'Paket',
            'hargasatuan' => 250,
            'totalharga' => 250,
            'anggaran_id' => $anggaran->id,
        ]);
        $akbKegiatanLain = Akb::create([
            'idblrinci' => $rkasKegiatanLain->idblrinci,
            'anggaran_id' => $anggaran->id,
        ]);
        AkbRinci::create([
            'akb_id' => $akbKegiatanLain->id,
            'idblrinci' => $rkasKegiatanLain->idblrinci,
            'anggaran_id' => $anggaran->id,
            'bulan' => 1,
            'volume' => 1,
            'nominal' => 250,
        ]);

        $rekanan = Rekanan::create([
            'sekolah_id' => $sekolah->id,
            'nama_rekanan' => 'Toko Uji',
        ]);
        $belanja = Belanja::create([
            'user_id' => $user->id,
            'rekanan_id' => $rekanan->id,
            'tanggal' => '2026-01-10',
            'no_bukti' => 'TEST-1',
            'uraian' => 'Belanja uji',
            'subtotal' => 200,
            'ppn' => 1,
            'pph' => 0,
            'transfer' => 200,
            'status' => Belanja::STATUS_POSTED,
            'anggaran_id' => $anggaran->id,
        ]);
        BelanjaRinci::create([
            'belanja_id' => $belanja->id,
            'idblrinci' => $rkas->idblrinci,
            'namakomponen' => $rkas->namakomponen,
            'harga_satuan' => 100,
            'volume' => 2,
            'bulan' => 1,
            'total_bruto' => 200,
        ]);

        Permission::findOrCreate('view-anggaran', 'web');
        $user->givePermissionTo('view-anggaran');
        Permission::findOrCreate('kelola-anggaran', 'web');
        $user->givePermissionTo('kelola-anggaran');
        $this->actingAs($user);

        $this->get('/rkas/penyesuaian-pagu/proses')
            ->assertRedirect(route('rkas.penyesuaian-pagu'))
            ->assertSessionHas('info');

        $this->get(route('rkas.penyesuaian-pagu'))
            ->assertOk()
            ->assertSee('Komponen Uji')
            ->assertSee('Rp1.200')
            ->assertSee('Rp400')
            ->assertSee('Rp224')
            ->assertSee('Rp976')
            ->assertSee('BARANG')
            ->assertDontSee('Belanja Barang Panjang');

        $this->get(route('rkas.penyesuaian-pagu', ['kegiatan' => $kegiatan->idbl]))
            ->assertOk()
            ->assertSee('Komponen Uji')
            ->assertDontSee('Komponen Kegiatan Lain');

        $this->get(route('rkas.penyesuaian-pagu', ['tw' => [1]]))
            ->assertOk()
            ->assertSee('Filter triwulan')
            ->assertSee('Pagu TW dipilih')
            ->assertSee('Realisasi TW dipilih')
            ->assertSee('Rp800')
            ->assertSee('Rp224')
            ->assertViewHas('twDipilih', fn ($tw) => $tw === [1]);

        $this->get(route('rkas.penyesuaian-pagu', ['tw' => [1, 3]]))
            ->assertOk()
            ->assertViewHas('twDipilih', fn ($tw) => $tw === [1, 3])
            ->assertSee('Rp1.200')
            ->assertSee('Rp224');

        $this->get(route('rkas.penyesuaian-pagu', [
            'kegiatan' => $kegiatan->idbl,
            'keterangan' => 'ATK untuk kelas',
        ]))
            ->assertOk()
            ->assertSee('Komponen Uji')
            ->assertDontSee('Komponen Tanpa PPN')
            ->assertDontSee('Komponen Kegiatan Lain')
            ->assertSee('<option value="ATK untuk kelas" selected>', false)
            ->assertDontSee('ATK kegiatan lain');

        $this->post(route('rkas.penyesuaian-pagu.proses'), [
            'jenis' => 'pergeseran',
            'kegiatan' => $kegiatan->idbl,
            'tw' => [1, 3],
            'komponen' => [$rkas->id, $rkasTanpaPpn->id],
        ])
            ->assertOk()
            ->assertSee('Bulan 1')
            ->assertSee('action="'.route('rkas.penyesuaian-pagu.simpan').'" method="POST"', false)
            ->assertSee('Pagu sudah direalisasi')
            ->assertSee('Rp200')
            ->assertSee('name="kegiatan" value="'.$kegiatan->idbl.'"', false)
            ->assertViewHas('twDipilih', fn ($tw) => $tw === [1, 3])
            ->assertDontSee('Komponen Kegiatan Lain')
            ->assertSee('PPN 12%')
            ->assertSee('value="3"', false)
            ->assertSee('name="volume['.$rkas->id.'][11]"', false)
            ->assertSee('Volume AKB / Satuan')
            ->assertSee('data-tax="0"', false)
            ->assertViewHas('komponen', fn ($items) => $items->firstWhere('id', $rkas->id)->volume_akb->get(1) === 5.0
                && $items->firstWhere('id', $rkas->id)->volume_akb->get(2) === 3.0
                && $items->firstWhere('id', $rkas->id)->volume_akb->get(7) === 4.0
                && $items->firstWhere('id', $rkas->id)->volume_akb->get(9) === 4.0
                && $items->firstWhere('id', $rkas->id)->volume_akb->get(11) === 0.0
                && $items->firstWhere('id', $rkas->id)->volume_tersisa->get(1) === 3.0
                && $items->firstWhere('id', $rkas->id)->volume_tersisa->get(2) === 3.0
                && $items->firstWhere('id', $rkas->id)->volume_tersisa->get(7) === 4.0
                && $items->firstWhere('id', $rkas->id)->volume_tersisa->get(9) === 4.0);

        $this->post(route('rkas.penyesuaian-pagu.proses'), [
            'jenis' => 'pergeseran',
            'kegiatan' => $kegiatan->idbl,
            'keterangan' => 'ATK untuk kelas',
            'komponen' => [$rkas->id, $rkasTanpaPpn->id],
        ])->assertSessionHasErrors('komponen');

        $this->post(route('rkas.penyesuaian-pagu.proses'), [
            'jenis' => 'pergeseran',
            'kegiatan' => $kegiatan->idbl,
            'keterangan' => 'ATK untuk kelas',
            'komponen' => [$rkas->id],
        ])->assertOk()
            ->assertSee('name="keterangan" value="ATK untuk kelas"', false);

        $volume = [
            $rkas->id => array_replace(array_fill(1, 12, 0), [1 => 3, 2 => 3, 7 => 4, 9 => 4]),
            $rkasTanpaPpn->id => array_replace(array_fill(1, 12, 0), [1 => 4]),
        ];
        $volume[$rkas->id][1] = 1;
        $volume[$rkas->id][7] = 0;
        $volume[$rkas->id][11] = 4;
        $volume[$rkasTanpaPpn->id][1] = 1;

        $volumeTidakValid = $volume;
        $volumeTidakValid[$rkas->id][11] = 7;
        $this->post(route('rkas.penyesuaian-pagu.simpan'), [
            'jenis' => 'pergeseran',
            'komponen' => [$rkas->id, $rkasTanpaPpn->id],
            'volume' => $volumeTidakValid,
        ])->assertSessionHasErrors();
        $this->assertDatabaseCount('penyesuaian_pagus', 0);

        $volumeTidakBerubah = [
            $rkas->id => array_replace(array_fill(1, 12, 0), [1 => 3, 2 => 3, 7 => 4, 9 => 4]),
            $rkasTanpaPpn->id => array_replace(array_fill(1, 12, 0), [1 => 4]),
        ];
        $this->post(route('rkas.penyesuaian-pagu.simpan'), [
            'jenis' => 'pergeseran',
            'komponen' => [$rkas->id, $rkasTanpaPpn->id],
            'volume' => $volumeTidakBerubah,
        ])->assertRedirect(route('rkas.penyesuaian-pagu'))
            ->assertSessionHas('error');
        $this->assertDatabaseCount('penyesuaian_pagus', 0);
        $this->assertDatabaseCount('penyesuaian_pagu_rincis', 0);

        BelanjaRinci::create([
            'belanja_id' => $belanja->id,
            'idblrinci' => $rkas->idblrinci,
            'namakomponen' => $rkas->namakomponen,
            'harga_satuan' => 100,
            'volume' => 1,
            'bulan' => 1,
            'total_bruto' => 100,
        ]);
        $volumeMelebihiPaguRealisasi = $volume;
        $volumeMelebihiPaguRealisasi[$rkas->id][1] = 0;
        $volumeMelebihiPaguRealisasi[$rkas->id][2] = 0;
        $this->post(route('rkas.penyesuaian-pagu.simpan'), [
            'jenis' => 'pergeseran',
            'komponen' => [$rkas->id, $rkasTanpaPpn->id],
            'volume' => $volumeMelebihiPaguRealisasi,
        ])->assertSessionHasErrors("volume.{$rkas->id}");
        $this->post(route('rkas.penyesuaian-pagu.simpan'), [
            'jenis' => 'perubahan',
            'komponen' => [$rkas->id, $rkasTanpaPpn->id],
            'volume' => $volumeMelebihiPaguRealisasi,
        ])->assertSessionHasErrors("volume.{$rkas->id}");
        $this->assertDatabaseCount('penyesuaian_pagus', 0);

        $headerPenyesuaian = PenyesuaianPagu::create([
            'anggaran_id' => $anggaran->id,
            'user_id' => $user->id,
            'jenis' => 'pergeseran',
            'tw' => 3,
        ]);
        $this->post(route('rkas.penyesuaian-pagu.simpan'), [
            'jenis' => 'pergeseran',
            'komponen' => [$rkas->id, $rkasTanpaPpn->id],
            'volume' => $volume,
        ])
            ->assertRedirect(route('rkas.penyesuaian-pagu'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('penyesuaian_pagus', 1);
        $this->assertDatabaseHas('penyesuaian_pagus', [
            'anggaran_id' => $anggaran->id,
            'user_id' => $user->id,
            'jenis' => 'pergeseran',
            'tw' => 3,
        ]);
        $this->assertDatabaseHas('penyesuaian_pagu_rincis', [
            'penyesuaian_pagu_id' => $headerPenyesuaian->id,
            'idblrinci' => $rkas->idblrinci,
            'bulan' => 1,
            'volume_awal' => 2,
            'volume_setelah' => 1,
            'volume_selisih' => 1,
            'ppn_persen' => 12,
            'nominal_selisih' => 100,
            'nominal_ppn' => 12,
            'pagu_dapat_digeser' => 112,
        ]);
        $this->assertDatabaseHas('penyesuaian_pagu_rincis', [
            'idblrinci' => $rkas->idblrinci,
            'bulan' => 7,
            'volume_awal' => 4,
            'volume_setelah' => 0,
            'volume_selisih' => 4,
            'pagu_dapat_digeser' => 448,
        ]);
        $this->assertDatabaseHas('penyesuaian_pagu_rincis', [
            'idblrinci' => $rkas->idblrinci,
            'bulan' => 11,
            'volume_awal' => 0,
            'volume_setelah' => 4,
            'volume_selisih' => -4,
            'nominal_selisih' => -400,
            'nominal_ppn' => -48,
            'pagu_dapat_digeser' => 0,
        ]);
        $this->assertDatabaseHas('penyesuaian_pagu_rincis', [
            'idblrinci' => $rkasTanpaPpn->idblrinci,
            'bulan' => 1,
            'volume_awal' => 4,
            'volume_setelah' => 1,
            'volume_selisih' => 3,
            'ppn_persen' => 0,
            'nominal_selisih' => 300,
            'nominal_ppn' => 0,
            'pagu_dapat_digeser' => 300,
        ]);
        $this->assertDatabaseCount('penyesuaian_pagu_rincis', 4);
        $this->assertDatabaseCount('penyesuaian_pagu_bulanans', 24);
        $this->assertDatabaseHas('penyesuaian_pagu_bulanans', [
            'penyesuaian_pagu_id' => $headerPenyesuaian->id,
            'idblrinci' => $rkas->idblrinci,
            'bulan' => 1,
            'qty_awal' => 5,
            'qty_akhir' => 4,
            'pagu_awal' => 500,
            'pagu_akhir' => 388,
        ]);
        $this->assertDatabaseHas('penyesuaian_pagu_bulanans', [
            'penyesuaian_pagu_id' => $headerPenyesuaian->id,
            'idblrinci' => $rkas->idblrinci,
            'bulan' => 7,
            'qty_awal' => 4,
            'qty_akhir' => 0,
            'pagu_awal' => 400,
            'pagu_akhir' => 0,
        ]);
        $this->assertDatabaseHas('penyesuaian_pagu_bulanans', [
            'penyesuaian_pagu_id' => $headerPenyesuaian->id,
            'idblrinci' => $rkas->idblrinci,
            'bulan' => 11,
            'qty_awal' => 0,
            'qty_akhir' => 4,
            'pagu_awal' => 0,
            'pagu_akhir' => 448,
        ]);

        $this->post(route('rkas.penyesuaian-pagu.simpan'), [
            'jenis' => 'pergeseran',
            'komponen' => [$rkas->id, $rkasTanpaPpn->id],
            'volume' => $volume,
        ])->assertSessionHasErrors('komponen');
        $this->assertDatabaseCount('penyesuaian_pagus', 1);
        $this->assertDatabaseCount('penyesuaian_pagu_rincis', 4);

        $this->get(route('rkas.penyesuaian-pagu'))
            ->assertOk()
            ->assertSee('Sudah dicatat pada anggaran ini · TW 3')
            ->assertSee('name="komponen[]" value="'.$rkas->id.'"', false)
            ->assertSee('disabled', false);

        $this->post(route('rkas.penyesuaian-pagu.proses'), [
            'jenis' => 'perubahan',
            'komponen' => [$rkas->id],
        ])->assertSessionHasErrors('komponen');

        $this->assertTrue(Schema::hasColumn('penyesuaian_pagu_rincis', 'idblrinci'));
        $this->assertFalse(Schema::hasColumn('penyesuaian_pagu_rincis', 'rkas_id'));
        $this->assertSame(800.0, (float) $rkas->fresh()->totalharga);
        $this->assertSame(5.0, (float) $rkas->fresh()->totalpajak);

        $this->get(route('rkas.penyesuaian-pagu.daftar', ['tw' => 3]))
            ->assertOk()
            ->assertSee('Pergeseran · TW 3')
            ->assertSee('Daftar Komponen Terdampak')
            ->assertSee('Lihat qty bulanan')
            ->assertSee('Qty awal')
            ->assertSee('Qty akhir')
            ->assertSee('Pagu awal')
            ->assertSee('Pagu akhir')
            ->assertSee('Hapus seluruh perubahan komponen')
            ->assertSee('Export Excel')
            ->assertSee(route('rkas.penyesuaian-pagu.daftar.export', ['tw' => 3]), false)
            ->assertSee(route('rkas.penyesuaian-pagu.komponen.destroy', 'KOMP-1'), false)
            ->assertSee('Komponen Uji')
            ->assertSee('Komponen Tanpa PPN')
            ->assertSee('Rekap Kode Rekening')
            ->assertSee('5.1.1')
            ->assertSee('Rp112')
            ->assertDontSee('Rp560')
            ->assertSee('Hapus rincian')
            ->assertSee(route('rkas.penyesuaian-pagu.rinci.destroy', PenyesuaianPaguRinci::first()), false)
            ->assertViewHas('komponenBerubah', function ($komponenBerubah) {
                $bulanKomponenUji = $komponenBerubah->get('KOMP-1')['bulan']->keyBy('nomor');

                return $bulanKomponenUji->get(1)['qty_awal'] === 5.0
                    && $bulanKomponenUji->get(1)['qty_perubahan'] === 4.0
                    && $bulanKomponenUji->get(1)['pagu_awal'] === 500.0
                    && $bulanKomponenUji->get(1)['pagu_akhir'] === 388.0
                    && $bulanKomponenUji->get(7)['qty_awal'] === 4.0
                    && $bulanKomponenUji->get(7)['qty_perubahan'] === 0.0
                    && $bulanKomponenUji->get(7)['pagu_awal'] === 400.0
                    && $bulanKomponenUji->get(7)['pagu_akhir'] === 0.0
                    && $bulanKomponenUji->get(7)['selisih_pagu'] === -400.0
                    && $bulanKomponenUji->get(11)['qty_awal'] === 0.0
                    && $bulanKomponenUji->get(11)['qty_perubahan'] === 4.0
                    && $bulanKomponenUji->get(11)['pagu_awal'] === 0.0
                    && $bulanKomponenUji->get(11)['pagu_akhir'] === 448.0
                    && $bulanKomponenUji->get(11)['selisih_pagu'] === 448.0;
            });

        $this->get(route('rkas.penyesuaian-pagu.daftar', ['tw' => 2]))
            ->assertOk()
            ->assertSee('Rekap Kode Rekening')
            ->assertSee('Belum ada rekap rekening untuk triwulan yang dipilih.')
            ->assertSee('Belum ada catatan pergeseran/perubahan');

        $this->get(route('rkas.penyesuaian-pagu.tw', ['tw' => 3]))
            ->assertOk()
            ->assertSee('Rekap Pagu per Kode Rekening · TW 3')
            ->assertSee('Rp448')
            ->assertSee('Rp0');

        $this->get(route('rkas.penyesuaian-pagu.tw', ['tw' => 4]))
            ->assertOk()
            ->assertSee('Rekap Pagu per Kode Rekening · TW 4')
            ->assertSee('+Rp448')
            ->assertSee('Rp448');

        $this->assertSame(400.0, (float) AkbRinci::query()
            ->where('akb_id', $akb->id)
            ->where('bulan', 7)
            ->value('nominal'));

        Excel::fake();
        $this->get(route('rkas.penyesuaian-pagu.tw.export', ['tw' => 3]))->assertOk();
        Excel::assertDownloaded('pagu-tw-3-hasil-penyesuaian-2026.xlsx', function ($export) {
            $sheets = $export->sheets();

            return count($sheets) === 2
                && $sheets[0]->title() === 'Rekap Pagu per Kode Rekening'
                && $sheets[0]->headings() === [
                    'No',
                    'Kode Rekening',
                    'Nama Akun',
                    'Pagu Awal',
                    'Penyesuaian Bersih',
                    'Pagu TW Setelah Penyesuaian',
                ]
                && $sheets[0]->array()[0] === [
                    1,
                    '5.1.1',
                    'BARANG',
                    "=SUMIF('Rincian Komponen'!\$D:\$D,B2,'Rincian Komponen'!\$O:\$O)",
                    "=SUMIF('Rincian Komponen'!\$D:\$D,B2,'Rincian Komponen'!\$P:\$P)",
                    '=D2+E2',
                ]
                && $sheets[1]->title() === 'Rincian Komponen'
                && $sheets[1]->headings() === [
                    'No',
                    'Kode Kegiatan',
                    'Nama Kegiatan',
                    'Kode Rekening',
                    'Nama Akun',
                    'ID Komponen',
                    'Nama Komponen',
                    'Spesifikasi',
                    'Keterangan',
                    'Satuan',
                    'Harga Satuan',
                    'PPN (%)',
                    'Volume Sebelum',
                    'Volume Sesudah',
                    'Pagu Awal TW',
                    'Penyesuaian Bersih',
                    'Pagu TW Hasil Penyesuaian',
                ]
                && $sheets[1]->array()[0] === [
                    1,
                    '01',
                    'Kegiatan Uji',
                    '5.1.1',
                    'BARANG',
                    'KOMP-1',
                    'Komponen Uji',
                    '',
                    'ATK untuk kelas',
                    'Unit',
                    100.0,
                    12,
                    4.0,
                    0.0,
                    '=ROUND(M2*K2*(1+L2/100),2)',
                    '=ROUND((N2-M2)*K2*(1+L2/100),2)',
                    '=O2+P2',
                ];
        });
        $this->get(route('rkas.penyesuaian-pagu.daftar.export', ['tw' => 3]))->assertOk();
        Excel::assertDownloaded('daftar-pergeseran-perubahan-pagu-tw-3-2026.xlsx', function ($export) {
            $sheets = $export->sheets();
            $rekapRows = collect($sheets[0]->array());
            $komponenRows = collect($sheets[1]->array());
            $bulanTujuhKomponenUji = $komponenRows->first(
                fn ($row) => $row[5] === 'KOMP-1' && $row[11] === 7
            );

            return count($sheets) === 2
                && $sheets[0]->title() === 'Rekap Kode Rekening'
                && $sheets[0]->headings() === ['No', 'Kode Rekening', 'Akun', 'Pagu Dapat Digeser/Diubah']
                && $rekapRows->contains(fn ($row) => $row[1] === '5.1.1' && (float) $row[3] === 112.0)
                && $sheets[1]->title() === 'Daftar Komponen'
                && $sheets[1]->headings() === [
                    'No',
                    'Kode Kegiatan',
                    'Kegiatan',
                    'Kode Rekening',
                    'Akun',
                    'ID Komponen',
                    'Nama Komponen',
                    'Spesifikasi',
                    'Keterangan',
                    'Satuan',
                    'Jenis Penyesuaian',
                    'Bulan',
                    'Qty Awal',
                    'Qty Akhir',
                    'Selisih Qty',
                    'Pagu Awal',
                    'Pagu Akhir',
                    'Selisih Pagu',
                    'Status',
                ]
                && $komponenRows->count() === 4
                && $komponenRows->every(fn ($row) => $row[18] === 'Berubah')
                && $bulanTujuhKomponenUji[12] === 4.0
                && $bulanTujuhKomponenUji[13] === 0.0
                && $bulanTujuhKomponenUji[15] === 400.0
                && $bulanTujuhKomponenUji[16] === 0.0
                && $bulanTujuhKomponenUji[18] === 'Berubah';
        });

        AkbRinci::query()
            ->where('akb_id', $akb->id)
            ->where('bulan', 7)
            ->update(['volume' => 99, 'nominal' => 9900]);
        $this->get(route('rkas.penyesuaian-pagu.daftar', ['tw' => 3]))
            ->assertOk()
            ->assertViewHas('komponenBerubah', function ($komponenBerubah) {
                $bulanTujuh = $komponenBerubah->get('KOMP-1')['bulan']->keyBy('nomor')->get(7);

                return $bulanTujuh['qty_awal'] === 4.0
                    && $bulanTujuh['qty_perubahan'] === 0.0
                    && $bulanTujuh['pagu_awal'] === 400.0;
            });

        $xlsx = Excel::raw(new PaguTriwulanExport(
            [['kode' => '1.1', 'akun' => 'Uji', 'pagu_dasar' => 100, 'penyesuaian' => -20, 'pagu_hasil' => 80]],
            [[
                'kodegiat' => '01',
                'namagiat' => 'Kegiatan Uji',
                'kode_rekening' => '1.1',
                'akun' => 'Uji',
                'idblrinci' => 'KOMP-1',
                'komponen' => 'Komponen Uji',
                'spek' => 'Spek',
                'keterangan' => 'Keterangan',
                'satuan' => 'Unit',
                'harga_satuan' => 100,
                'ppn_persen' => 12,
                'volume_awal' => 1,
                'volume_setelah' => 0.8,
                'pagu_dasar' => 112,
                'penyesuaian' => -22.4,
                'pagu_hasil' => 89.6,
            ]],
            3
        ), \Maatwebsite\Excel\Excel::XLSX);
        $this->assertNotEmpty($xlsx);

        $this->delete(route('rkas.penyesuaian-pagu.komponen.destroy', 'KOMP-2'), ['tw' => 3])
            ->assertRedirect(route('rkas.penyesuaian-pagu.daftar', ['tw' => 3]))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('penyesuaian_pagu_rincis', ['idblrinci' => 'KOMP-2']);
        $this->assertDatabaseCount('penyesuaian_pagu_rincis', 3);
        $this->assertDatabaseCount('penyesuaian_pagu_bulanans', 12);

        $rincianKomponen = PenyesuaianPaguRinci::query()
            ->where('idblrinci', $rkas->idblrinci)
            ->get();
        foreach ($rincianKomponen as $index => $rinci) {
            $this->delete(route('rkas.penyesuaian-pagu.rinci.destroy', $rinci))
                ->assertRedirect(route('rkas.penyesuaian-pagu.daftar', ['tw' => 3]))
                ->assertSessionHas('success');

            if ($index === 0) {
                $this->assertContains($rkas->idblrinci, PenyesuaianPaguRinci::query()->pluck('idblrinci')->all());
                $this->post(route('rkas.penyesuaian-pagu.proses'), [
                    'jenis' => 'perubahan',
                    'komponen' => [$rkas->id],
                ])->assertSessionHasErrors('komponen');
            }
        }

        $this->assertNotContains($rkas->idblrinci, PenyesuaianPaguRinci::query()->pluck('idblrinci')->all());
        $this->get(route('rkas.penyesuaian-pagu'))
            ->assertOk()
            ->assertViewHas('komponenSudahDisesuaikan', fn ($idblrinci) => ! in_array($rkas->idblrinci, $idblrinci, true));
        $this->get(route('rkas.penyesuaian-pagu.daftar', ['tw' => 3]))
            ->assertOk()
            ->assertSee('Belum ada catatan pergeseran/perubahan')
            ->assertDontSee('Komponen Uji');
        $this->assertDatabaseCount('penyesuaian_pagus', 0);
        $this->assertDatabaseCount('penyesuaian_pagu_rincis', 0);
        $this->assertDatabaseCount('penyesuaian_pagu_bulanans', 0);
    }
}
