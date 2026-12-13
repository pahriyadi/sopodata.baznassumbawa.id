@php
    $tglKeluar = $sppd->tanggal_dikeluarkan->copy()->locale('id')->translatedFormat('j F Y');
    $tglBerangkat = $sppd->tanggal_berangkat->copy()->locale('id')->translatedFormat('j F Y');
    $tglKembali = $sppd->tanggal_kembali->copy()->locale('id')->translatedFormat('j F Y');
    $terbilang = \App\Models\Sppd::terbilangHari($sppd->lama_hari);
@endphp

@include('pdf.partials.kop')

<table style="width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 9.5pt;">
    <tr>
        <td style="width: 48%;"></td>
        <td style="width: 52%; vertical-align: top;">
            <table class="inner-clean">
                <tr>
                    <td style="width: 82px;">Lembar Ke</td>
                    <td style="width: 12px;">:</td>
                    <td>{{ $lembarKe ?? '' }}</td>
                </tr>
                <tr>
                    <td>Kode No.</td>
                    <td>:</td>
                    <td></td>
                </tr>
                <tr>
                    <td>Nomor</td>
                    <td>:</td>
                    <td>{{ $sppd->nomor_sppd }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<div style="text-align: center; font-weight: bold; font-size: 11pt; margin-bottom: 8px; line-height: 1.25;">
    <div style="text-decoration: underline;">SURAT PERINTAH PERJALANAN DINAS</div>
    <div>( S P P D )</div>
</div>

<table class="apbd-main">
    <tr>
        <td style="width: 5%; text-align: center;">1.</td>
        <td style="width: 43%;">Pejabat yang memberi perintah</td>
        <td style="width: 52%;"><span class="colon">:</span> {{ $sppd->pejabat_jabatan }}</td>
    </tr>
    <tr>
        <td style="text-align: center;">2.</td>
        <td>Nama pegawai yang diperintah</td>
        <td><span class="colon">:</span> {{ $person['nama'] }}</td>
    </tr>
    <tr>
        <td style="text-align: center;">3.</td>
        <td>
            <div>a. Pangkat/Golongan menurut PP No. 6</div>
            <div style="padding-left: 14px;">Tahun 1997</div>
            <div>b. Jabatan</div>
            <div>c. Tingkat menurut Peraturan Perjalanan</div>
        </td>
        <td>
            <div><span class="colon">:</span></div>
            <div>&nbsp;</div>
            <div><span class="colon">:</span> {{ $person['jabatan'] }}</div>
            <div><span class="colon">:</span></div>
        </td>
    </tr>
    <tr>
        <td style="text-align: center;">4.</td>
        <td>Maksud Perjalanan Dinas</td>
        <td>
            <table class="inner-clean">
                <tr>
                    <td style="width: 12px;">:</td>
                    <td style="text-align: justify;">{{ $sppd->maksud_perjalanan }}</td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td style="text-align: center;">5.</td>
        <td>Alat Angkut yang Dipergunakan</td>
        <td><span class="colon">:</span> {{ $sppd->alat_angkut }}</td>
    </tr>
    <tr>
        <td style="text-align: center;">6.</td>
        <td>
            <div>a. Tempat Berangkat</div>
            <div>b. Tempat Tujuan</div>
        </td>
        <td>
            <div><span class="colon">:</span> {{ $sppd->tempat_berangkat }}</div>
            <div><span class="colon">:</span> {{ $sppd->tempat_tujuan }}</div>
        </td>
    </tr>
    <tr>
        <td style="text-align: center;">7.</td>
        <td>
            <div>a. Lamanya Perjalanan Dinas</div>
            <div>b. Tanggal Berangkat</div>
            <div>c. Tanggal harus Kembali</div>
        </td>
        <td>
            <div><span class="colon">:</span> {{ $sppd->lama_hari }} ({{ $terbilang }}) Hari</div>
            <div><span class="colon">:</span> {{ $tglBerangkat }}</div>
            <div><span class="colon">:</span> {{ $tglKembali }}</div>
        </td>
    </tr>
    <tr>
        <td style="text-align: center;">8.</td>
        <td>Pengikut</td>
        <td><span class="colon">:</span></td>
    </tr>
    <tr>
        <td style="text-align: center;">9.</td>
        <td>
            <div>Pembebanan Anggaran</div>
            <div>a. Instansi</div>
            <div>b. Mata Anggaran</div>
        </td>
        <td>
            <div><span class="colon">:</span></div>
            <div><span class="colon">:</span> BAZNAS Kab. Sumbawa</div>
            <table class="inner-clean">
                <tr>
                    <td style="width: 12px;">:</td>
                    <td>{{ $sppd->pembebanan_anggaran }}</td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td style="text-align: center;">10.</td>
        <td>Keterangan Lain-lain</td>
        <td><span class="colon">:</span> {{ $sppd->keterangan_lain }}</td>
    </tr>
</table>

<table style="width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 10pt;">
    <tr>
        <td style="width: 52%;"></td>
        <td style="width: 48%; vertical-align: top;">
            <table class="inner-clean">
                <tr>
                    <td style="width: 108px;">Dikeluarkan di</td>
                    <td style="width: 12px;">:</td>
                    <td>{{ $sppd->tempat_dikeluarkan }}</td>
                </tr>
                <tr>
                    <td>Pada Tanggal</td>
                    <td>:</td>
                    <td>{{ $tglKeluar }}</td>
                </tr>
            </table>
            <div style="text-align: center; margin-top: 4px;">
                <div>Ketua,</div>
                <div style="height: 50px;"></div>
                <div style="font-weight: bold;">{{ $sppd->pejabat_nama }}</div>
            </div>
        </td>
    </tr>
</table>
