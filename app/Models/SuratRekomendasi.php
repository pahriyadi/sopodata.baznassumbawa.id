<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SuratRekomendasi extends Model
{
    protected $fillable = [
        'permohonan_id',
        'nomor_rekomendasi',
        'tanggal_rekomendasi',
        'jenis_rekomendasi',
        'tujuan_instansi',
        'nominal_disetujui',
        'bentuk_bantuan',
        'isi_rekomendasi',
        'penandatangan_id',
        'status_persetujuan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_rekomendasi' => 'date',
            'nominal_disetujui' => 'decimal:2',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penandatangan_id');
    }

    public function penyaluran(): HasOne
    {
        return $this->hasOne(Penyaluran::class);
    }

    public static function terbilangRupiah(int $angka): string
    {
        $angka = abs($angka);
        if ($angka === 0) {
            return 'Nol Rupiah';
        }

        $terbilang = self::terbilang($angka);

        return trim($terbilang).' Rupiah';
    }

    private static function terbilang(int $angka): string
    {
        $satuan = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        if ($angka < 12) {
            return $satuan[$angka];
        }
        if ($angka < 20) {
            return self::terbilang($angka - 10).' Belas';
        }
        if ($angka < 100) {
            return trim(self::terbilang(intdiv($angka, 10)).' Puluh '.self::terbilang($angka % 10));
        }
        if ($angka < 200) {
            return trim('Seratus '.self::terbilang($angka - 100));
        }
        if ($angka < 1000) {
            return trim(self::terbilang(intdiv($angka, 100)).' Ratus '.self::terbilang($angka % 100));
        }
        if ($angka < 2000) {
            return trim('Seribu '.self::terbilang($angka - 1000));
        }
        if ($angka < 1000000) {
            return trim(self::terbilang(intdiv($angka, 1000)).' Ribu '.self::terbilang($angka % 1000));
        }
        if ($angka < 1000000000) {
            return trim(self::terbilang(intdiv($angka, 1000000)).' Juta '.self::terbilang($angka % 1000000));
        }

        return trim(self::terbilang(intdiv($angka, 1000000000)).' Miliar '.self::terbilang($angka % 1000000000));
    }
}
