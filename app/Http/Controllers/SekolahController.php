<?php

namespace App\Http\Controllers;

use App\Models\Anggaran;
use App\Models\PejabatTahunan;
use App\Models\Sekolah;
use App\Models\Sudin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SekolahController extends Controller
{
    public function index()
    {
        // Ambil data sekolah langsung melalui relasi user yang login
        $setting = Auth::user()->sekolah;

        if (! $setting) {
            return redirect()->route('dashboard')->with('error', 'Instansi Anda belum terdaftar.');
        }

        // Ambil anggaran melalui relasi sekolah
        $anggarans = $setting->anggarans;
        $sudins = Sudin::orderBy('nama', 'asc')->get();
        $tahunAktif = $setting->tahunAnggaranAktif();

        return view('sekolah.index', compact('setting', 'anggarans', 'sudins', 'tahunAktif'));
    }

    public function pejabatByAnggaran(Anggaran $anggaran)
    {
        $sekolah = Auth::user()->sekolah;

        if (! $sekolah || (int) $anggaran->sekolah_id !== (int) $sekolah->id) {
            abort(404);
        }

        $tahun = (int) $anggaran->tahun;
        $kepalaSekolah = $sekolah->pejabatUntukTahun($tahun, 'kepala_sekolah');
        $bendahara = $sekolah->pejabatUntukTahun($tahun, 'bendahara');

        return response()->json([
            'tahun' => $tahun,
            'kepala_sekolah' => [
                'nama' => $kepalaSekolah->nama ?? '',
                'nip' => $kepalaSekolah->nip ?? '',
            ],
            'bendahara' => [
                'nama' => $bendahara->nama ?? '',
                'nip' => $bendahara->nip ?? '',
                'bank' => $bendahara->bank ?? '',
                'no_rekening' => $bendahara->no_rekening ?? '',
            ],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_sekolah' => 'required|string|max:255',
            'npsn' => 'nullable|string|max:20',
            'nama_kepala_sekolah' => 'required|string|max:255',
            'nip_kepala_sekolah' => 'required|string|max:30',
            'nama_bendahara' => 'required|string|max:255',
            'nip_bendahara' => 'required|string|max:30',
            'nama_pengurus_barang' => 'nullable|string|max:255',
            'nip_pengurus_barang' => 'nullable|string|max:50',
            'bank_bendahara' => 'nullable|string|max:100',
            'no_rekening' => 'nullable|string|max:50',
            'triwulan_aktif' => 'required|integer|between:1,4',
            'sudin' => 'required',
            'anggaran_id_aktif' => 'required|exists:anggarans,id',

            // Field Baru
            'alamat' => 'nullable|string',
            'latitude' => 'nullable|string',
            'longitude' => 'nullable|string',
            'nomor_surat' => 'nullable|string',
            'kode_surat' => 'nullable|string',
            'kelurahan' => 'nullable|string|max:100',
            'kecamatan' => 'nullable|string|max:100',
            'kota' => 'nullable|string|max:100',
            'kodepos' => 'nullable|string|max:10',
            'telp' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // Max 2MB
        ]);

        // Ambil semua input kecuali logo untuk sementara
        $data = $request->except('logo');

        // Cek jika ada upload logo baru
        if ($request->hasFile('logo')) {
            // Ambil data sekolah lama untuk hapus logo lama jika ada
            $sekolahLama = Sekolah::where('user_id', Auth::id())->first();
            if ($sekolahLama && $sekolahLama->logo) {
                Storage::disk('public')->delete($sekolahLama->logo);
            }

            // Simpan logo baru
            $path = $request->file('logo')->store('logos', 'public');
            $data['logo'] = $path;
        }

        // Ambil ID sekolah dari user yang sedang login
        $sekolahId = Auth::user()->sekolah_id;

        // Simpan atau Update
        $sekolah = Sekolah::updateOrCreate(
            ['id' => $sekolahId], // Kunci pencarian: Cari sekolah yang ID-nya ini
            $data                 // Data yang akan diupdate/diisi
        );

        $anggaranAktif = Anggaran::find($request->anggaran_id_aktif);
        if ($anggaranAktif) {
            $tahunAktif = (int) $anggaranAktif->tahun;

            PejabatTahunan::updateOrCreate(
                ['sekolah_id' => $sekolah->id, 'tahun' => $tahunAktif, 'jabatan' => 'kepala_sekolah'],
                ['nama' => $request->nama_kepala_sekolah, 'nip' => $request->nip_kepala_sekolah]
            );

            PejabatTahunan::updateOrCreate(
                ['sekolah_id' => $sekolah->id, 'tahun' => $tahunAktif, 'jabatan' => 'bendahara'],
                [
                    'nama' => $request->nama_bendahara,
                    'nip' => $request->nip_bendahara,
                    'bank' => $request->bank_bendahara,
                    'no_rekening' => $request->no_rekening,
                ]
            );

            Auth::user()->update(['tahun_perencanaan_aktif' => $tahunAktif]);
        }

        // 2. Update user (pastikan foreign key sinkron)
        Auth::user()->update([
            'sekolah_id' => $sekolah->id,
        ]);

        // --- LOGIKA TOGGLE IS_AKTIF PADA TABEL ANGGARAN ---

        // 3. Set semua anggaran sekolah ini menjadi false
        Anggaran::where('sekolah_id', $sekolah->id)
            ->update(['is_aktif' => false]);

        // 4. Set anggaran yang dipilih menjadi true
        Anggaran::where('id', $request->anggaran_id_aktif)
            ->update(['is_aktif' => true]);

        return back()->with('success', 'Pengaturan berhasil disimpan. Anggaran aktif telah diperbarui!');
    }
}
