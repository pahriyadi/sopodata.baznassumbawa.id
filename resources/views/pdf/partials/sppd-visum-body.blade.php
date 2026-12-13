@php
    $tglBerangkat = $sppd->tanggal_berangkat->copy()->locale('id')->translatedFormat('j F Y');
    $tglKembali = $sppd->tanggal_kembali->copy()->locale('id')->translatedFormat('j F Y');
@endphp

<table style="width: 100%; border-collapse: collapse; margin-bottom: 4px; font-size: 9.5pt;">
    <tr>
        <td style="width: 46%; vertical-align: bottom; font-weight: bold; padding-bottom: 2px;">
            Selaku Pelaksana Teknis Kegiatan
        </td>
        <td style="width: 54%; vertical-align: top;">
            <table class="inner-clean">
                <tr>
                    <td style="width: 110px; font-weight: bold;">Berangkat dari</td>
                    <td style="width: 12px;">:</td>
                    <td>{{ $sppd->tempat_berangkat }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Pada Tanggal</td>
                    <td>:</td>
                    <td>{{ $tglBerangkat }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Ke</td>
                    <td>:</td>
                    <td>{{ $sppd->tempat_tujuan }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<table class="sppd-visum">
    @foreach (['I', 'II', 'III', 'IV'] as $rom)
        <tr>
            <td style="width: 5%; font-weight: bold; vertical-align: top; padding: 6px 4px;">{{ $rom }}</td>
            <td style="width: 45%; vertical-align: top; padding: 6px 6px; height: 95px;">
                <table class="inner-clean">
                    <tr><td style="width: 95px; font-weight: bold;">Tiba di</td><td style="width: 10px;">:</td><td></td></tr>
                    <tr><td style="font-weight: bold;">Pada Tanggal</td><td>:</td><td></td></tr>
                    <tr><td style="font-weight: bold;">Kepala</td><td>:</td><td></td></tr>
                </table>
            </td>
            <td style="width: 50%; vertical-align: top; padding: 6px 6px; height: 95px;">
                <table class="inner-clean">
                    <tr><td style="width: 108px; font-weight: bold;">Berangkat Dari</td><td style="width: 10px;">:</td><td></td></tr>
                    <tr><td style="font-weight: bold;">Pada Tanggal</td><td>:</td><td></td></tr>
                    <tr><td style="font-weight: bold;">Kepala</td><td>:</td><td></td></tr>
                </table>
            </td>
        </tr>
    @endforeach
</table>

<table style="width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 9.5pt;">
    <tr>
        <td style="width: 50%;"></td>
        <td style="width: 50%; vertical-align: top;">
            <table class="inner-clean" style="margin-bottom: 4px;">
                <tr>
                    <td style="width: 118px; font-weight: bold;">Pada Tanggal</td>
                    <td style="width: 12px;">:</td>
                    <td>{{ $tglKembali }}</td>
                </tr>
            </table>
            <div style="text-align: justify; line-height: 1.35;">
                Telah diperiksa dengan keterangan bahwa perjalanan tersebut di atas benar dilakukan atas perintahnya dan semata-mata untuk kepentingan jabatan dalam waktu yang sesingkat-singkatnya.
            </div>
            <div style="text-align: center; margin-top: 10px;">
                <div>Ketua</div>
                <div style="height: 52px;"></div>
                <div style="font-weight: bold;">{{ $sppd->pejabat_nama }}</div>
            </div>
        </td>
    </tr>
</table>
