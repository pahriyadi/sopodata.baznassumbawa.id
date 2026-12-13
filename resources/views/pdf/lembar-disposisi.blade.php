<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar Disposisi - {{ $permohonan->nomor_registrasi }}</title>
    <style>
        @page { margin: 12px 24px 22px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.2px; color: #111827; line-height: 1.3; }
        .kop-compact { text-align: center; margin-bottom: 5px; }
        .title {
            text-align: center;
            font-size: 10px;
            font-weight: bold;
            color: #991b1b;
            border: 1px solid #111827;
            padding: 3px;
            background: #ffffff;
        }
        table.box { width: 100%; border-collapse: collapse; margin-top: -1px; }
        table.box td, table.box th { border: 1px solid #111827; padding: 3px 5px; vertical-align: top; }
        .chk {
            display: inline-block;
            width: 8px;
            height: 8px;
            border: 1px solid #111827;
            text-align: center;
            line-height: 8px;
            font-size: 7.5px;
            margin-right: 3px;
            vertical-align: middle;
        }
        .row-item { margin-bottom: 1px; }
    </style>
</head>
<body>
    @php
        $logoBase64 = null;
        if (! empty($kop->logo_path)) {
            $fullPath = storage_path('app/public/'.$kop->logo_path);
            if (file_exists($fullPath)) {
                $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
                $logoBase64 = 'data:image/'.$ext.';base64,'.base64_encode(file_get_contents($fullPath));
            }
        }
        $compactLogoHeight = min(56, (int) ($kop->logo_height ?? 56));
    @endphp
    <div class="kop-compact">
        @if ($logoBase64)
            <img src="{{ $logoBase64 }}" style="height: {{ $compactLogoHeight }}px; width: auto; display: inline-block;" alt="Logo BAZNAS">
        @endif
    </div>

    @php
        $latestDisp = $permohonan->lembarDisposisis->first();
        $asnafName = strtolower($permohonan->mustahik->asnaf->nama_asnaf ?? '');
        $jabTargetId = $latestDisp?->kepada_jabatan_id;
        $harap = strtolower($latestDisp?->instruksi_harap ?? '');
        $sifat = $latestDisp?->sifat_disposisi ?? '';
        $judulDisposisi = $latestDisp?->judul_disposisi
            ?: $permohonan->jenisPermohonan->judul_disposisi
            ?: ($permohonan->jenisPermohonan->butuh_rumah_singgah
                ? 'LEMBAR DISPOSISI RUMAH SINGGAH'
                : 'LEMBAR DISPOSISI '.strtoupper($permohonan->jenisPermohonan->nama_jenis));
        $isRumahSinggah = $permohonan->jenisPermohonan->butuh_rumah_singgah || $permohonan->rumahSinggah;
    @endphp

    <div class="title">{{ $judulDisposisi }}</div>

    <table class="box">
        <tr>
            <td width="58%">
                <strong>Nama Pemohon :</strong> {{ $permohonan->pemohon->nama_lengkap }}
                <span style="font-size: 7.5px; color: #475569;">(Mustahik: {{ $permohonan->mustahik->nama_lengkap }})</span><br>
                <strong>No Surat :</strong> {{ $permohonan->suratPermohonan->nomor_surat ?: $permohonan->nomor_registrasi }} &nbsp;|&nbsp;
                <strong>Tgl :</strong> {{ $permohonan->tanggal_pengajuan->format('d/m/Y') }}
            </td>
            <td width="42%">
                <strong>Diterima Tgl :</strong> {{ $permohonan->tanggal_pengajuan->format('d/m/Y') }} &nbsp;|&nbsp;
                <strong>Agenda :</strong> {{ $latestDisp?->nomor_agenda ?: '-' }}<br>
                <strong>Sifat :</strong>
                <span class="chk">{!! ($sifat === 'Segera' || $sifat === 'Sangat Segera') ? '&#x2713;' : '&nbsp;' !!}</span> Segera &nbsp;
                <span class="chk">{!! $sifat === 'Rahasia' ? '&#x2713;' : '&nbsp;' !!}</span> Rahasia
            </td>
        </tr>
        <tr>
            <td colspan="2"><strong>Hal :</strong> {{ $permohonan->perihal }}</td>
        </tr>
    </table>

    <table class="box">
        <tr>
            <td width="34%">
                <div style="margin-bottom: 2px;"><strong>Diteruskan kepada sdr:</strong></div>
                @foreach ($jabatans as $jab)
                    <div class="row-item">
                        <span class="chk">{!! $jabTargetId === $jab->id ? '&#x2713;' : '&nbsp;' !!}</span> {{ $jab->nama_jabatan }}
                    </div>
                @endforeach
            </td>
            <td width="36%">
                <div style="margin-bottom: 2px;"><strong>Dengan hormat harap:</strong></div>
                @foreach ($kop->instruksiList() as $h)
                    <div class="row-item">
                        <span class="chk">{!! $harap === strtolower($h) ? '&#x2713;' : '&nbsp;' !!}</span> {{ $h }}
                    </div>
                @endforeach
            </td>
            <td width="30%">
                <div style="margin-bottom: 2px;"><strong>ASNAF :</strong></div>
                @foreach (['Fakir', 'Miskin', 'Amil', 'Muallaf', 'Riqab', 'Gharimin', 'Fisabilillah', 'Ibnu Sabil'] as $as)
                    <div class="row-item">
                        <span class="chk">{!! $asnafName === strtolower($as) ? '&#x2713;' : '&nbsp;' !!}</span> {{ $as }}
                    </div>
                @endforeach
            </td>
        </tr>
    </table>

    <table class="box">
        <tr>
            <td width="50%" rowspan="2" style="height: 150px;">
                <strong>Catatan Ketua :</strong><br>
                <div>{{ $latestDisp?->catatan_ketua ?: ($latestDisp?->isi_disposisi ?? '') }}</div>
            </td>
            <td width="50%" style="height: 75px;">
                <strong>Catatan Waka :</strong> {{ $latestDisp?->catatan_waka ?? '' }}
            </td>
        </tr>
        <tr>
            <td style="height: 75px;">
                <strong>{{ $isRumahSinggah ? 'Lama untuk Menempati :' : 'Catatan Tindak Lanjut :' }}</strong>
                {{ $latestDisp?->lama_menempati ?: ($latestDisp?->catatan_tindak_lanjut ?? ($permohonan->rumahSinggah ? $permohonan->rumahSinggah->tanggal_masuk->format('d/m/Y').' s/d '.$permohonan->rumahSinggah->tanggal_keluar_rencana->format('d/m/Y') : '')) }}
            </td>
        </tr>
    </table>

    @include('pdf.partials.footer')
</body>
</html>
