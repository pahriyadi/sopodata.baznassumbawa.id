<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClosingMingguanItem extends Model
{
    public const SUMBER_DANA_OPTIONS = [
        'zakat' => 'Zakat',
        'infak_sedekah' => 'Infak dan Sedekah',
        'amil' => 'Amil',
    ];

    public const JENIS_DANA_BY_SUMBER = [
        'zakat' => [
            'zakat_maal' => 'Zakat Maal',
            'zakat_fitrah' => 'Zakat Fitrah',
        ],
        'infak_sedekah' => [
            'infak_tidak_terikat' => 'Infak/Sedekah Tidak Terikat',
            'infak_terikat' => 'Infak/Sedekah Terikat',
            'infak_penyaluran' => 'Infak Penyaluran',
            'csr' => 'CSR',
            'kurban' => 'Kurban',
            'fidyah' => 'Fidyah',
            'dskl' => 'DSKL',
            'infak_amil' => 'Infak/Sedekah untuk Amil',
        ],
        'amil' => [],
    ];

    public const JENIS_DANA_OPTIONS = [
        'zakat_maal' => 'Zakat Maal',
        'zakat_fitrah' => 'Zakat Fitrah',
        'infak_tidak_terikat' => 'Infak/Sedekah Tidak Terikat',
        'infak_terikat' => 'Infak/Sedekah Terikat',
        'infak_penyaluran' => 'Infak Penyaluran',
        'csr' => 'CSR',
        'kurban' => 'Kurban',
        'fidyah' => 'Fidyah',
        'dskl' => 'DSKL',
        'infak_amil' => 'Infak/Sedekah untuk Amil',
    ];

    public const SIFAT_PENYALURAN_OPTIONS = [
        'pendistribusian' => 'Pendistribusian',
        'pendayagunaan' => 'Pendayagunaan',
    ];

    public const JENIS_HEWAN_KURBAN_OPTIONS = [
        '' => '-- Tidak Ada --',
        'sapi_kerbau' => 'Sapi/Kerbau',
        'domba_kambing' => 'Domba/Kambing',
    ];

    public const PROGRAM_PRIORITAS_IKK_OPTIONS = [
        '' => '-- Reguler (Otomatis) --',
        'entaskan_kemiskinan' => '1.6 Keluar dari Garis Kemiskinan',
        'menjadi_muzaki' => '1.7 Mustahik Menjadi Muzaki',
        'siaga_bencana' => '2.01 Program Siaga Bencana',
        'rumah_sehat' => '2.02 Rumah Sehat / Klinik Pratama',
        'rtlh' => '2.03/2.04 Program RTLH',
        'z_mart' => '2.05/2.06 Program Z-Mart',
        'z_chicken' => '2.07/2.08 Program Z-Chicken',
        'zakat_microfinance' => '2.09/2.10 Zakat Microfinance',
        'beasiswa' => '2.11 Penyaluran Beasiswa',
        'santripreneur' => '2.12 Penyaluran Santripreneur',
        'kampung_zakat' => '2.13 Desa / Kampung Zakat',
        'kemiskinan_stunting' => '2.14 Kemiskinan Ekstrim & Stunting',
    ];

    protected $fillable = [
        'closing_mingguan_id',
        'permohonan_id',
        'keputusan_pleno_id',
        'pengajuan_dana_amil_id',
        'sppd_id',
        'nominal_cair',
        'keterangan_item',
        'sumber_dana',
        'jenis_dana',
        'is_dana_titipan',
        'sifat_penyaluran',
        'program_prioritas_ikk',
        'jenis_hewan_kurban',
        'jumlah_ekor_kurban',
    ];

    protected function casts(): array
    {
        return [
            'nominal_cair' => 'decimal:2',
            'is_dana_titipan' => 'boolean',
            'jumlah_ekor_kurban' => 'integer',
        ];
    }

    public function getJenisDanaLabelAttribute(): string
    {
        if (empty($this->jenis_dana)) {
            return 'Tidak Ada';
        }

        return self::JENIS_DANA_OPTIONS[$this->jenis_dana] ?? ucfirst(str_replace('_', ' ', $this->jenis_dana));
    }

    public function closingMingguan(): BelongsTo
    {
        return $this->belongsTo(ClosingMingguan::class);
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function keputusanPleno(): BelongsTo
    {
        return $this->belongsTo(KeputusanPleno::class);
    }

    public function pengajuanDanaAmil(): BelongsTo
    {
        return $this->belongsTo(PengajuanDanaAmil::class);
    }

    public function sppd(): BelongsTo
    {
        return $this->belongsTo(Sppd::class);
    }
}
