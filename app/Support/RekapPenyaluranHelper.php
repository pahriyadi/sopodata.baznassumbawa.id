<?php

namespace App\Support;

use App\Models\ProgramBantuan;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RekapPenyaluranHelper
{
    public static function resolveBidangProgram(?ProgramBantuan $program): string
    {
        if (! $program) {
            return 'Lainnya';
        }

        if (! empty($program->bidang_program)) {
            return $program->bidang_program;
        }

        return match (strtoupper((string) $program->kode_program)) {
            'PD' => 'Bidang Kemanusiaan',
            'SH' => 'Bidang Kesehatan',
            'CR' => 'Bidang Pendidikan',
            'MK' => 'Bidang Ekonomi',
            'TQ' => 'Bidang Dakwah-Advokasi',
            default => $program->nama_program,
        };
    }

    public static function getBidangList(): array
    {
        $bidangList = ProgramBantuan::query()
            ->orderBy('id')
            ->get()
            ->map(fn (ProgramBantuan $p) => self::resolveBidangProgram($p))
            ->unique()
            ->values()
            ->all();

        $defaultBidang = [
            'Bidang Kemanusiaan',
            'Bidang Kesehatan',
            'Bidang Pendidikan',
            'Bidang Ekonomi',
            'Bidang Dakwah-Advokasi',
        ];

        foreach ($defaultBidang as $b) {
            if (! in_array($b, $bidangList, true)) {
                $bidangList[] = $b;
            }
        }

        return $bidangList;
    }

    /**
     * Build dynamic Asnaf & Bidang Program comparison data.
     *
     * @param  iterable<int, array{nominal: float, jenis_dana: string, is_dana_titipan: bool, kode_asnaf: string, program: ?ProgramBantuan}>  $currentRows
     * @param  iterable<int, array{nominal: float, jenis_dana: string, is_dana_titipan: bool, kode_asnaf: string, program: ?ProgramBantuan}>  $previousRows
     */
    public static function build(
        iterable $currentRows,
        iterable $previousRows,
        int $tahunIni,
        int $tahunLalu,
        string $periodeColLabel
    ): array {
        $bidangList = self::getBidangList();

        return [
            'tahun_ini' => $tahunIni,
            'tahun_lalu' => $tahunLalu,
            'bulan_label' => $periodeColLabel,
            'bidang_list' => $bidangList,
            'current' => self::aggregate($currentRows, $bidangList),
            'previous' => self::aggregate($previousRows, $bidangList),
        ];
    }

    public static function mapClosingItems(Collection $items): Collection
    {
        return $items->map(fn ($item) => [
            'nominal' => (float) $item->nominal_cair,
            'jenis_dana' => $item->jenis_dana ?: 'zakat_maal',
            'is_dana_titipan' => (bool) $item->is_dana_titipan,
            'sifat_penyaluran' => $item->sifat_penyaluran ?: 'pendistribusian',
            'program_prioritas_ikk' => $item->program_prioritas_ikk,
            'jenis_hewan_kurban' => $item->jenis_hewan_kurban,
            'jumlah_ekor_kurban' => (int) ($item->jumlah_ekor_kurban ?? 0),
            'kode_asnaf' => strtoupper((string) ($item->permohonan?->mustahik?->asnaf?->kode_asnaf ?? '')),
            'mustahik_id' => $item->permohonan?->mustahik_id,
            'has_nrm' => ! empty($item->permohonan?->mustahik?->kode_mustahik),
            'desa_id' => $item->permohonan?->mustahik?->desa_id,
            'program' => $item->permohonan?->programBantuan,
        ]);
    }

    public static function mapPenyalurans(Collection $penyalurans): Collection
    {
        return $penyalurans->map(function ($pen) {
            $closingItem = $pen->permohonan?->closingItem;

            return [
                'nominal' => (float) $pen->nominal_disalurkan,
                'jenis_dana' => $closingItem?->jenis_dana ?: 'zakat_maal',
                'is_dana_titipan' => (bool) ($closingItem?->is_dana_titipan ?? false),
                'sifat_penyaluran' => $closingItem?->sifat_penyaluran ?: 'pendistribusian',
                'program_prioritas_ikk' => $closingItem?->program_prioritas_ikk,
                'jenis_hewan_kurban' => $closingItem?->jenis_hewan_kurban,
                'jumlah_ekor_kurban' => (int) ($closingItem?->jumlah_ekor_kurban ?? 0),
                'kode_asnaf' => strtoupper((string) ($pen->asnaf?->kode_asnaf ?? $pen->mustahik?->asnaf?->kode_asnaf ?? '')),
                'mustahik_id' => $pen->mustahik_id,
                'has_nrm' => ! empty($pen->mustahik?->kode_mustahik),
                'desa_id' => $pen->mustahik?->desa_id,
                'program' => $pen->programBantuan,
            ];
        });
    }

    public static function formatPeriodeColLabel(Carbon $awal, Carbon $akhir): string
    {
        $awalId = $awal->copy()->locale('id');
        $akhirId = $akhir->copy()->locale('id');

        if ($awal->year === $akhir->year && $awal->month === $akhir->month) {
            return $awalId->translatedFormat('F');
        }

        if ($awal->year === $akhir->year) {
            return $awalId->translatedFormat('M').' - '.$akhirId->translatedFormat('M');
        }

        return $awalId->translatedFormat('M Y').' - '.$akhirId->translatedFormat('M Y');
    }

    private static function aggregate(iterable $rows, array $bidangList): array
    {
        $maalKeys = ['FAKIR', 'MISKIN', 'AMIL', 'MUALLAF', 'RIQAB', 'GHARIMIN', 'FISABILILLAH', 'IBNU_SABIL'];
        $fitrahKeys = ['FAKIR', 'MISKIN', 'AMIL'];
        $infakKeys = ['infak_tidak_terikat', 'infak_terikat', 'infak_penyaluran', 'csr', 'kurban', 'fidyah', 'dskl', 'infak_amil'];

        $maal = array_fill_keys($maalKeys, 0.0);
        $fitrah = array_fill_keys($fitrahKeys, 0.0);
        $infak = array_fill_keys($infakKeys, 0.0);
        $bidang = array_fill_keys($bidangList, 0.0);
        $bidangTitipan = array_fill_keys($bidangList, 0.0);

        $kurban = ['sapi_kerbau' => 0, 'domba_kambing' => 0];
        $mustahikPerBidang = array_fill_keys($bidangList, []);

        $pendistribusianMustahiks = [];
        $pendayagunaanMustahiks = [];
        $nrmMustahiks = [];
        $allDesas = [];
        $pendayagunaanDesas = [];
        $ikkUnitCounts = [];
        $ikkDesaSets = [];

        foreach ($rows as $row) {
            $nominal = (float) $row['nominal'];
            $jenisDana = $row['jenis_dana'] ?: 'zakat_maal';
            $kodeAsnaf = strtoupper((string) ($row['kode_asnaf'] ?? ''));

            if ($jenisDana === 'zakat_maal' && isset($maal[$kodeAsnaf])) {
                $maal[$kodeAsnaf] += $nominal;
            } elseif ($jenisDana === 'zakat_fitrah' && isset($fitrah[$kodeAsnaf])) {
                $fitrah[$kodeAsnaf] += $nominal;
            } elseif (isset($infak[$jenisDana])) {
                $infak[$jenisDana] += $nominal;
            }

            $bidangName = self::resolveBidangProgram($row['program'] ?? null);
            if (! empty($row['is_dana_titipan'])) {
                $bidangTitipan[$bidangName] = ($bidangTitipan[$bidangName] ?? 0.0) + $nominal;
            } else {
                $bidang[$bidangName] = ($bidang[$bidangName] ?? 0.0) + $nominal;
            }

            $jenisHewan = $row['jenis_hewan_kurban'] ?? null;
            $jumlahEkor = (int) ($row['jumlah_ekor_kurban'] ?? 0);
            if ($jumlahEkor > 0 && isset($kurban[$jenisHewan])) {
                $kurban[$jenisHewan] += $jumlahEkor;
            }

            $mustahikId = $row['mustahik_id'] ?? null;
            $desaId = $row['desa_id'] ?? null;
            $sifat = $row['sifat_penyaluran'] ?? 'pendistribusian';
            $ikkTag = $row['program_prioritas_ikk'] ?? null;

            if ($mustahikId) {
                $mustahikPerBidang[$bidangName][$mustahikId] = true;
                if ($sifat === 'pendayagunaan') {
                    $pendayagunaanMustahiks[$mustahikId] = true;
                } else {
                    $pendistribusianMustahiks[$mustahikId] = true;
                }
                if (! empty($row['has_nrm'])) {
                    $nrmMustahiks[$mustahikId] = true;
                }
            }

            if ($desaId) {
                $allDesas[$desaId] = true;
                if ($sifat === 'pendayagunaan') {
                    $pendayagunaanDesas[$desaId] = true;
                }
            }

            if (! empty($ikkTag)) {
                $ikkUnitCounts[$ikkTag] = ($ikkUnitCounts[$ikkTag] ?? 0) + 1;
                if ($desaId) {
                    $ikkDesaSets[$ikkTag][$desaId] = true;
                }
            }
        }

        $mustahikBidangCounts = [];
        foreach ($bidangList as $b) {
            $mustahikBidangCounts[$b] = count($mustahikPerBidang[$b] ?? []);
        }

        $ikk = [
            '1.1' => count($pendistribusianMustahiks),
            '1.2' => count($pendayagunaanMustahiks),
            '1.3' => count($nrmMustahiks),
            '1.4' => count($allDesas),
            '1.5' => count($pendayagunaanDesas),
            '1.6' => $ikkUnitCounts['entaskan_kemiskinan'] ?? 0,
            '1.7' => $ikkUnitCounts['menjadi_muzaki'] ?? 0,
            '2.01' => $ikkUnitCounts['siaga_bencana'] ?? 0,
            '2.02' => $ikkUnitCounts['rumah_sehat'] ?? 0,
            '2.03' => $ikkUnitCounts['rtlh'] ?? 0,
            '2.04' => count($ikkDesaSets['rtlh'] ?? []),
            '2.05' => $ikkUnitCounts['z_mart'] ?? 0,
            '2.06' => count($ikkDesaSets['z_mart'] ?? []),
            '2.07' => $ikkUnitCounts['z_chicken'] ?? 0,
            '2.08' => count($ikkDesaSets['z_chicken'] ?? []),
            '2.09' => $ikkUnitCounts['zakat_microfinance'] ?? 0,
            '2.10' => count($ikkDesaSets['zakat_microfinance'] ?? []),
            '2.11' => $ikkUnitCounts['beasiswa'] ?? 0,
            '2.12' => $ikkUnitCounts['santripreneur'] ?? 0,
            '2.13' => count($ikkDesaSets['kampung_zakat'] ?? []),
            '2.14' => $ikkUnitCounts['kemiskinan_stunting'] ?? 0,
        ];
        $ikk['1'] = $ikk['1.1'] + $ikk['1.2'];
        $ikk['2'] = $ikk['2.01'] + $ikk['2.02'] + $ikk['2.03'] + $ikk['2.05'] + $ikk['2.07'] + $ikk['2.09'] + $ikk['2.11'] + $ikk['2.12'] + $ikk['2.14'];

        $totalMaal = array_sum($maal);
        $totalFitrah = array_sum($fitrah);
        $totalInfak = array_sum($infak);

        return [
            'zakat_maal' => $maal,
            'total_zakat_maal' => $totalMaal,
            'zakat_fitrah' => $fitrah,
            'total_zakat_fitrah' => $totalFitrah,
            'infak' => $infak,
            'total_infak' => $totalInfak,
            'total_asnaf' => $totalMaal + $totalFitrah + $totalInfak,
            'kurban' => [
                'sapi_kerbau' => $kurban['sapi_kerbau'],
                'domba_kambing' => $kurban['domba_kambing'],
                'total' => $kurban['sapi_kerbau'] + $kurban['domba_kambing'],
            ],
            'bidang' => $bidang,
            'total_bidang' => array_sum($bidang),
            'bidang_titipan' => $bidangTitipan,
            'total_bidang_titipan' => array_sum($bidangTitipan),
            'mustahik_bidang' => $mustahikBidangCounts,
            'total_mustahik_bidang' => array_sum($mustahikBidangCounts),
            'ikk' => $ikk,
        ];
    }
}
