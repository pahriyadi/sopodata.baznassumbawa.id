<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanDokumen extends Model
{
    protected $fillable = [
        'nama_lembaga',
        'nama_daerah',
        'alamat_kop',
        'kontak_kop',
        'logo_path',
        'logo_height',
        'nama_ketua',
        'jabatan_penandatangan',
        'kota_surat',
        'opsi_instruksi_disposisi',
    ];

    public function instruksiList(): array
    {
        $raw = trim((string) $this->opsi_instruksi_disposisi);
        if ($raw === '') {
            return [
                'Untuk diketahui',
                'Segera ditindak',
                'Proses lebih lanjut',
                'Koordinasi kepada Waka',
                'Sesuai dengan aturan',
                'Wakili',
                'Untuk dipertimbangkan',
            ];
        }

        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw))));
    }

    public static function current(): self
    {
        return self::first() ?? new self([
            'nama_lembaga' => 'BADAN AMIL ZAKAT NASIONAL (BAZNAS)',
            'nama_daerah' => 'KABUPATEN SUMBAWA',
            'alamat_kop' => 'Jl. Kebayan, Kompleks Kantor Bupati Sumbawa, Sumbawa Besar',
            'kontak_kop' => 'Email: baznaskab.sumbawa@baznas.go.id',
            'logo_height' => 110,
            'nama_ketua' => 'Ketua BAZNAS Kab. Sumbawa',
            'jabatan_penandatangan' => 'Ketua BAZNAS Kabupaten Sumbawa',
            'kota_surat' => 'Sumbawa Besar',
        ]);
    }
}
