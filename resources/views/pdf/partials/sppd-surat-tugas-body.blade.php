@php
    $tglKeluar = $sppd->tanggal_dikeluarkan->copy()->locale('id')->translatedFormat('j F Y');
    $tglBerangkat = $sppd->tanggal_berangkat->copy()->locale('id')->translatedFormat('j F Y');
    $tglKembali = $sppd->tanggal_kembali->copy()->locale('id')->translatedFormat('j F Y');
    $terbilang = \App\Models\Sppd::terbilangHari($sppd->lama_hari);
    $tanggalRentang = $sppd->tanggal_berangkat->isSameDay($sppd->tanggal_kembali)
        ? $tglBerangkat
        : ($sppd->tanggal_berangkat->month === $sppd->tanggal_kembali->month && $sppd->tanggal_berangkat->year === $sppd->tanggal_kembali->year
            ? $sppd->tanggal_berangkat->format('j').' s/d '.$tglKembali
            : $tglBerangkat.' s/d '.$tglKembali);
    $isApbd = ($sppd->sumber_dana ?? 'AMIL') === 'APBD';
    $apbdPeople = array_merge([['nama' => $sppd->pegawai_nama, 'jabatan' => $sppd->pegawai_jabatan]], $sppd->pengikut ?? []);
@endphp

@include('pdf.partials.kop')

<div style="text-align: center; font-weight: bold; font-size: 12pt; margin-bottom: 16px;">SURAT TUGAS</div>

<table style="width: 100%; border-collapse: collapse; margin-bottom: 16px;">
    <tr>
        <td style="width: 125px; padding: 3px 0; font-weight: bold; vertical-align: top;">Nomor</td>
        <td style="width: 14px; padding: 3px 0; vertical-align: top;">:</td>
        <td style="padding: 3px 0; font-weight: bold; vertical-align: top;">{{ $sppd->nomor_surat_tugas }}</td>
    </tr>
    <tr><td colspan="3" style="height: 8px;"></td></tr>
    <tr>
        <td style="padding: 2px 0; font-weight: bold; vertical-align: top;">Nama</td>
        <td style="padding: 2px 0; vertical-align: top;">:</td>
        <td style="padding: 2px 0; vertical-align: top;">{{ $sppd->pejabat_nama }}</td>
    </tr>
    <tr>
        <td style="padding: 2px 0; font-weight: bold; vertical-align: top;">Jabatan</td>
        <td style="padding: 2px 0; vertical-align: top;">:</td>
        <td style="padding: 2px 0; font-weight: bold; vertical-align: top;">{{ $sppd->pejabat_jabatan }}</td>
    </tr>
</table>

<div style="text-align: center; font-weight: bold; margin: 14px 0;">MEMERINTAHKAN &nbsp; :</div>

<table style="width: 100%; border-collapse: collapse; margin-bottom: 24px;">
    <tr>
        <td style="width: 125px; padding: 3px 0; font-weight: bold; vertical-align: top;">Kepada</td>
        <td style="width: 14px; padding: 3px 0; vertical-align: top;">:</td>
        <td style="padding: 3px 0; vertical-align: top;"></td>
    </tr>
    <tr>
        <td style="padding: 3px 0; font-weight: bold; vertical-align: top;">Nama</td>
        <td style="padding: 3px 0; vertical-align: top;">:</td>
        <td style="padding: 3px 0; vertical-align: top;">
            @if ($isApbd)
                @foreach ($apbdPeople as $idx => $p)
                    <div>{{ $idx + 1 }}. {{ $p['nama'] }}</div>
                @endforeach
            @else
                <div>- {{ $sppd->pegawai_nama }}</div>
            @endif
        </td>
    </tr>
    <tr><td colspan="3" style="height: 10px;"></td></tr>
    <tr>
        <td style="padding: 3px 0; font-weight: bold; vertical-align: top;">Untuk</td>
        <td style="padding: 3px 0; vertical-align: top;">:</td>
        <td style="padding: 3px 0; vertical-align: top; text-align: justify;">{{ $sppd->maksud_perjalanan }}</td>
    </tr>
    <tr><td colspan="3" style="height: 10px;"></td></tr>
    <tr>
        <td style="padding: 3px 0; font-weight: bold; vertical-align: top;">Lamanya</td>
        <td style="padding: 3px 0; vertical-align: top;">:</td>
        <td style="padding: 3px 0; font-weight: bold; vertical-align: top;">{{ $sppd->lama_hari }} ({{ $terbilang }}) Hari Pada Tanggal {{ $tanggalRentang }}</td>
    </tr>
</table>

<table style="width: 100%; border-collapse: collapse; margin-top: 24px;">
    <tr>
        <td style="width: 52%;"></td>
        <td style="width: 48%; vertical-align: top;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="width: 112px; font-weight: bold; padding: 1px 0;">Dikeluarkan di</td>
                    <td style="width: 10px; padding: 1px 0;">:</td>
                    <td style="padding: 1px 0;">{{ $sppd->tempat_dikeluarkan }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold; padding: 1px 0;">Pada Tanggal</td>
                    <td style="padding: 1px 0;">:</td>
                    <td style="padding: 1px 0;">{{ $tglKeluar }}</td>
                </tr>
            </table>
            <div style="text-align: center; margin-top: 8px;">
                <div>Ketua</div>
                <div style="height: 54px;"></div>
                <div style="font-weight: bold;">{{ $sppd->pejabat_nama }}</div>
            </div>
        </td>
    </tr>
</table>
