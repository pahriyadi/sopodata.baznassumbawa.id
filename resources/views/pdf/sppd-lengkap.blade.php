<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Tugas &amp; SPPD - {{ $sppd->nomor_sppd }}</title>
    <style>
        @page { size: a4 portrait; margin: 12mm 15mm 14mm 15mm; }
        body { font-family: "Times New Roman", Times, DejaVu Serif, serif; font-size: 10.5pt; color: #000000; line-height: 1.35; margin: 0; padding: 0; }
        .page-break { page-break-before: always; }
        table.sppd-header-box { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.sppd-header-box td { border: 1px solid #000000; }
        table.sppd-main { width: 100%; border-collapse: collapse; font-size: 10pt; }
        table.sppd-main > tbody > tr > td { border: 1px solid #000000; padding: 4px 6px; vertical-align: top; }
        table.sppd-pengikut { width: 100%; border-collapse: collapse; }
        table.sppd-pengikut th, table.sppd-pengikut td { border: 1px solid #000000; padding: 2px 5px; font-size: 9.5pt; }
        table.inner-clean { width: 100%; border-collapse: collapse; }
        table.inner-clean td { border: none !important; padding: 0 !important; vertical-align: top; }
        .colon { display: inline-block; width: 10px; }
        table.sppd-visum { width: 100%; border-collapse: collapse; }
        table.sppd-visum > tbody > tr > td { border-top: 1px solid #000000; border-bottom: 1px solid #000000; }
        table.sppd-visum > tbody > tr > td:first-child { border-left: 1px solid #000000; }
        table.sppd-visum > tbody > tr > td:last-child { border-right: 1px solid #000000; }
        table.apbd-main { width: 100%; border-collapse: collapse; font-size: 9.5pt; }
        table.apbd-main > tbody > tr > td { border: 1px solid #000000; padding: 3.5px 6px; vertical-align: top; }
    </style>
</head>
<body>
    @include('pdf.partials.sppd-surat-tugas-body')

    @if (($sppd->sumber_dana ?? 'AMIL') === 'APBD')
        @php
            $people = array_merge([['nama' => $sppd->pegawai_nama, 'jabatan' => $sppd->pegawai_jabatan]], $sppd->pengikut ?? []);
        @endphp
        @foreach ($people as $idx => $person)
            <div class="page-break"></div>
            @include('pdf.partials.sppd-apbd-lembar-body', ['person' => $person, 'lembarKe' => $idx + 1])
            <div class="page-break"></div>
            @include('pdf.partials.sppd-visum-body')
        @endforeach
    @else
        <div class="page-break"></div>
        @include('pdf.partials.sppd-lembar-body')
        <div class="page-break"></div>
        @include('pdf.partials.sppd-visum-body')
    @endif
</body>
</html>
