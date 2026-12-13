@php
    $tglKeluar = $sppd->tanggal_dikeluarkan->copy()->locale('id')->translatedFormat('j F Y');
    $tglBerangkat = $sppd->tanggal_berangkat->copy()->locale('id')->translatedFormat('j F Y');
    $tglKembali = $sppd->tanggal_kembali->copy()->locale('id')->translatedFormat('j F Y');
    $terbilangLower = strtolower(\App\Models\Sppd::terbilangHari($sppd->lama_hari));

    $logoBase64 = null;
    if (! empty($kop?->logo_path)) {
        $fullPath = storage_path('app/public/'.$kop->logo_path);
        if (file_exists($fullPath)) {
            $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
            $logoBase64 = 'data:image/'.$ext.';base64,'.base64_encode(file_get_contents($fullPath));
        }
    }

    $pengikutList = array_values($sppd->pengikut ?? []);
@endphp

<table class="sppd-header-box">
    <tr>
        <td style="width: 38%; text-align: center; vertical-align: middle; padding: 8px;">
            @if ($logoBase64)
                <img src="{{ $logoBase64 }}" style="max-height: 75px; max-width: 100%; width: auto;" alt="Logo BAZNAS">
            @else
                <div style="font-weight: bold; font-size: 11pt;">BAZNAS</div>
                <div style="font-size: 8.5pt;">KABUPATEN SUMBAWA</div>
            @endif
        </td>
        <td style="width: 62%; text-align: center; vertical-align: middle; font-size: 12pt; padding: 12px;">
            SURAT PERINTAH PERJALANAN DINAS
        </td>
    </tr>
</table>

<table class="sppd-main">
    <tr>
        <td style="width: 44%; font-weight: bold; padding-left: 24px;">Nomor</td>
        <td style="width: 56%;"><span class="colon">:</span> {{ $sppd->nomor_sppd }}</td>
    </tr>
    <tr>
        <td style="font-weight: bold;">1. &nbsp; Pejabat yang memberi perintah</td>
        <td><span class="colon">:</span> {{ $sppd->pejabat_jabatan }}</td>
    </tr>
    <tr>
        <td style="font-weight: bold;">2. &nbsp; Nama Anggota yang diperintahkan – Jabatan</td>
        <td>
            <table class="inner-clean">
                <tr>
                    <td style="width: 12px;">:</td>
                    <td>
                        <div>{{ $sppd->pegawai_nama }}</div>
                        <div>{{ $sppd->pegawai_jabatan }}</div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td style="font-weight: bold;">3. &nbsp; Maksud Perjalanan Dinas</td>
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
        <td style="font-weight: bold;">4. &nbsp; Alat Angkut yang Dipergunakan</td>
        <td><span class="colon">:</span> {{ $sppd->alat_angkut }}</td>
    </tr>
    <tr>
        <td style="font-weight: bold;">
            <div>5. &nbsp; Tempat Berangkat</div>
            <div style="padding-left: 22px;">Tempat Tujuan</div>
        </td>
        <td>
            <div><span class="colon">:</span> {{ $sppd->tempat_berangkat }}</div>
            <div><span class="colon">:</span> {{ $sppd->tempat_tujuan }}</div>
        </td>
    </tr>
    <tr>
        <td style="font-weight: bold;">6. &nbsp; Lamanya Perjalanan Dinas</td>
        <td><span class="colon">:</span> {{ $sppd->lama_hari }} ({{ $terbilangLower }}) Hari</td>
    </tr>
    <tr>
        <td style="font-weight: bold;">
            <div>7. &nbsp; Tanggal Berangkat</div>
            <div style="padding-left: 22px;">Tanggal Kembali</div>
        </td>
        <td>
            <div><span class="colon">:</span> {{ $tglBerangkat }}</div>
            <div><span class="colon">:</span> {{ $tglKembali }}</div>
        </td>
    </tr>
    <tr>
        <td colspan="2" style="font-weight: bold;">8. &nbsp; Pengikut</td>
    </tr>
    <tr>
        <td colspan="2" style="padding: 0;">
            <table class="sppd-pengikut">
                <tr>
                    <th style="width: 7%;">&nbsp;</th>
                    <th style="width: 37%; text-align: center;">Nama</th>
                    <th style="width: 56%; text-align: center;">Jabatan</th>
                </tr>
                @for ($i = 0; $i < 5; $i++)
                    @php $rowP = $pengikutList[$i] ?? null; @endphp
                    <tr>
                        <td style="text-align: center; font-weight: bold;">{{ $i + 1 }}.</td>
                        <td style="text-align: center;">{{ $rowP['nama'] ?? '-' }}</td>
                        <td style="text-align: center;">{{ $rowP['jabatan'] ?? '-' }}</td>
                    </tr>
                @endfor
            </table>
        </td>
    </tr>
    <tr>
        <td style="font-weight: bold;">9. &nbsp; Pembebanan Anggaran</td>
        <td>{{ $sppd->pembebanan_anggaran }}</td>
    </tr>
    <tr>
        <td style="vertical-align: top; height: 195px; padding-top: 8px;">
            <table class="inner-clean">
                <tr>
                    <td style="width: 170px; font-weight: bold;">10. &nbsp; Keterangan Lain-lain</td>
                    <td style="width: 12px;">:</td>
                    <td>{{ $sppd->keterangan_lain }}</td>
                </tr>
            </table>
        </td>
        <td style="vertical-align: top; text-align: center; padding-top: 10px; padding-bottom: 12px;">
            <div>Dikeluarkan di {{ $sppd->tempat_dikeluarkan }}</div>
            <div>Pada tanggal : {{ $tglKeluar }}</div>
            <div>BADAN AMIL ZAKAT NASIONAL</div>
            <div>KABUPATEN SUMBAWA</div>
            <div>Ketua</div>
            <div style="height: 68px;"></div>
            <div style="font-weight: bold;">{{ $sppd->pejabat_nama }}</div>
        </td>
    </tr>
</table>
