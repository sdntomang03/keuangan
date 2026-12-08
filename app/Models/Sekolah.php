<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sekolah extends Model
{
    use HasFactory;

    // Menentukan nama tabel secara eksplisit (opsional tapi disarankan)
    protected $table = 'sekolahs';

    protected $fillable = [
        'user_id',
        'nama_sekolah',
        'npsn',
        'nama_kepala_sekolah',
        'nip_kepala_sekolah',
        'nama_bendahara',
        'nip_bendahara',
        'nama_pengurus_barang',
        'nip_pengurus_barang',
        'bank_bendahara',
        'no_rekening',
        'anggaran_id_aktif',
        'triwulan_aktif',
        'alamat',
        'kelurahan',
        'kecamatan',
        'kota',
        'kodepos',
        'telp',
        'email',
        'logo',
        'latitude',
        'longitude',
        'nomor_surat',
        'kode_surat',
        'sudin',
    ];

    // app/Models/Sekolah.php
    public function users(): HasMany
    {
        // Nama method dibuat jamak (users) karena jumlahnya banyak
        return $this->hasMany(User::class, 'sekolah_id');
    }

    /**
     * Relasi ke semua daftar anggaran (BOS 2024, BOS 2025, BOP 2025, dll)
     */
    public function anggarans(): HasMany
    {
        return $this->hasMany(Anggaran::class);
    }

    public function pejabatTahunans(): HasMany
    {
        return $this->hasMany(PejabatTahunan::class);
    }

    public function pejabatUntukTahun(int $tahun, ?string $jabatan = null)
    {
        $query = $this->pejabatTahunans()->where('tahun', $tahun);

        return $jabatan ? $query->where('jabatan', $jabatan)->first() : $query->get()->keyBy('jabatan');
    }

    public function tahunAnggaranAktif(): ?int
    {
        $anggaran = $this->anggaranAktif;

        if (! $anggaran) {
            $anggaran = $this->anggarans()->where('is_aktif', true)->first();
        }

        return $anggaran ? (int) $anggaran->tahun : null;
    }

    protected function pejabatAktif(?string $jabatan)
    {
        $tahun = $this->tahunAnggaranAktif();

        if (! $tahun) {
            return null;
        }

        return $this->pejabatUntukTahun($tahun, $jabatan);
    }

    public function getNamaKepalaSekolahAttribute($value)
    {
        return $this->pejabatAktif('kepala_sekolah')?->nama;
    }

    public function getNipKepalaSekolahAttribute($value)
    {
        return $this->pejabatAktif('kepala_sekolah')?->nip;
    }

    public function getNamaBendaharaAttribute($value)
    {
        return $this->pejabatAktif('bendahara')?->nama;
    }

    public function getNipBendaharaAttribute($value)
    {
        return $this->pejabatAktif('bendahara')?->nip;
    }

    public function getBankBendaharaAttribute($value)
    {
        return $this->pejabatAktif('bendahara')?->bank;
    }

    public function getNoRekeningAttribute($value)
    {
        return $this->pejabatAktif('bendahara')?->no_rekening;
    }

    /**
     * Relasi ke Anggaran yang sedang aktif dipilih
     */
    public function anggaranAktif(): BelongsTo
    {
        return $this->belongsTo(Anggaran::class, 'anggaran_id_aktif');
    }

    public function rekanans()
    {
        return $this->hasMany(Rekanan::class, 'sekolah_id');
    }

    public function Sudin()
    {
        return $this->belongsTo(Sudin::class, 'sudin');
    }

    public function relasiSudin(): BelongsTo
    {
        // Ubah nama method menjadi relasiSudin agar tidak bentrok dengan kolom 'sudin'
        return $this->belongsTo(Sudin::class, 'sudin');
    }
}
