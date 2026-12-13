<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Tugas - {{ $sppd->nomor_surat_tugas }}</title>
    <style>
        @page { size: a4 portrait; margin: 14mm 18mm 18mm 18mm; }
        body { font-family: "Times New Roman", Times, DejaVu Serif, serif; font-size: 11pt; color: #000000; line-height: 1.4; margin: 0; padding: 0; }
    </style>
</head>
<body>
    @include('pdf.partials.sppd-surat-tugas-body')
    @include('pdf.partials.footer')
</body>
</html>
