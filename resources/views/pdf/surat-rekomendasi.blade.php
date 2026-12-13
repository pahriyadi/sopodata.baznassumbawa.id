<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Rekomendasi - {{ $permohonan->suratRekomendasi->nomor_rekomendasi ?? '' }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 14mm 18mm 18mm 18mm;
        }
        body {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 11.5pt;
            color: #000000;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        table.top-meta { width: 100%; border-collapse: collapse; margin-top: 4px; margin-bottom: 16px; }
        table.top-meta td { vertical-align: top; padding: 1px 0; }
        table.inner-clean { width: 100%; border-collapse: collapse; }
        table.inner-clean td { padding: 1px 0; vertical-align: top; }
        .indent { text-indent: 34px; text-align: justify; margin: 0 0 10px 0; }
        .title { text-align: center; margin-bottom: 16px; }
        .title h2 { margin: 0; font-size: 13pt; text-decoration: underline; }
        table.meta { width: 100%; border-collapse: collapse; margin: 12px 0; }
        table.meta td { padding: 4px 6px; vertical-align: top; }
        .ttd { margin-top: 36px; text-align: right; }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    @php
        $rek = $permohonan->suratRekomendasi;
        $m = $permohonan->mustahik;
        $pem = $permohonan->pemohon;
        $sp = $permohonan->suratPermohonan;
        $rs = $permohonan->rumahSinggah;

        $isEksternalProv = str_contains(strtolower($rek->jenis_rekomendasi ?? ''), 'eksternal')
            || str_contains(strtolower($rek->tujuan_instansi ?? ''), 'prov');
    @endphp

    @if ($isEksternalProv)
        @php
            $kota = $kop?->kota_surat ?: 'Sumbawa Besar';
            $tanggalSurat = ($rek->tanggal_rekomendasi ?? now())->copy()->locale('id')->translatedFormat('d F Y');
            $tujuanKetua = $rek->tujuan_instansi ? 'Ketua '.$rek->tujuan_instansi : 'Ketua BAZNAS Prov. NTB';
            if (str_starts_with(strtolower($rek->tujuan_instansi ?? ''), 'ketua')) {
                $tujuanKetua = $rek->tujuan_instansi;
            }

            $alamatParts = [];
            if (! empty($m->alamat)) {
                $alamatParts[] = $m->alamat;
            }
            if ($m->desa?->nama_desa && ! str_contains(strtolower($m->alamat ?? ''), strtolower($m->desa->nama_desa))) {
                $alamatParts[] = 'Desa '.$m->desa->nama_desa;
            }
            if ($m->desa?->kecamatan?->nama_kecamatan) {
                $alamatParts[] = 'Kecamatan '.$m->desa->kecamatan->nama_kecamatan.', Kabupaten Sumbawa';
            }
            $alamatFull = $alamatParts ? implode(' ', $alamatParts) : '-';

            $diagnosa = $sp?->diagnosa_sakit ?: ($rek->isi_rekomendasi ?: '-');
            $jenisRawat = $sp?->tindakan_perawatan ?: 'Rawat Jalan';
            $rsTujuan = $sp?->rumah_sakit ?: ($rs?->rumah_sakit_rujukan ?: 'Rumah Sakit Umum Provinsi di Mataram');
            $nominal = (int) ($rek->nominal_disetujui ?? 0);
            $terbilang = \App\Models\SuratRekomendasi::terbilangRupiah($nominal);
            $namaKetua = $kop?->nama_ketua ?: 'Syukri Rahmat, S.Ag., M.M.Inov';
        @endphp

        <table class="top-meta">
            <tr>
                <td style="width: 64%;">
                    <table class="inner-clean">
                        <tr>
                            <td style="width: 78px;">Nomor</td>
                            <td style="width: 12px;">:</td>
                            <td>{{ $rek->nomor_rekomendasi }}</td>
                        </tr>
                        <tr>
                            <td>Lampiran</td>
                            <td>:</td>
                            <td>-</td>
                        </tr>
                        <tr>
                            <td>Hal</td>
                            <td>:</td>
                            <td><strong><u>Rekomendasi</u></strong></td>
                        </tr>
                    </table>
                </td>
                <td style="width: 36%; text-align: right;">
                    <div><u>{{ $kota }}, {{ $tanggalSurat }}</u></div>
                </td>
            </tr>
        </table>

        <div style="margin-bottom: 16px;">
            <div>Yth. &nbsp;&nbsp;&nbsp; <strong>{{ $tujuanKetua }}</strong></div>
            <div style="padding-left: 42px;">di -</div>
            <div style="padding-left: 62px;">Mataram</div>
        </div>

        <div style="margin-bottom: 12px;">
            <div><strong>Assalaamu'alaikum Warahmatullahi Wabarakatuh.</strong></div>
            <p class="indent" style="margin-top: 4px;">
                Semoga Allah Subhanahu Wata'ala senantiasa menyertai kita dengan kemudahan dan keberhasilan serta kebahagiaan. Amiin yaa rabbal 'aalamin.
            </p>
        </div>

        <p class="indent">
            Berdasarkan surat yang diajukan oleh Saudara <strong>{{ $pem?->nama_lengkap ?: $m->nama_lengkap }}</strong> tentang Permohonan Rekomendasi untuk pengobatan pasien atas nama <strong>{{ $m->nama_lengkap }}</strong>, yang beralamat di {{ $alamatFull }}.
        </p>

        <p class="indent">
            Berdasarkan Surat Rujukan Keterangan Dokter Rumah Sakit Umum Daerah Sumbawa yang bersangkutan menderita sakit "{{ $diagnosa }}" yang saat ini sudah dirujuk dan sedang menjalani <strong>{{ $jenisRawat }}</strong> di {{ $rsTujuan }} dan BAZNAS Kabupaten Sumbawa telah memberikan bantuan biaya pendamping pasien sebesar Rp. {{ number_format($nominal, 0, ',', '.') }},- ({{ $terbilang }}).
        </p>

        <p class="indent">
            Sehubungan dengan hal tersebut di atas, sesuai hasil kajian Wakil Ketua IV Bidang Administrasi SDM dan Umum BAZNAS Kabupaten Sumbawa, maka dengan ini kami <strong>MEREKOMENDASIKAN</strong> kepada yang tersebut namanya diatas untuk mendapat bantuan dari BAZNAS Prov. NTB di Mataram.
        </p>

        <p class="indent">
            Demikian Surat Rekomendasi ini kami buat untuk mendapat persetujuan sebagaimana mestinya dan sebelumnya kami sampaikan terima kasih.
        </p>

        <div style="margin-top: 12px; margin-bottom: 24px;">
            <strong>Wassalaamu'alaikum Warahmatullahi Wabarakatuh.</strong>
        </div>

        <table style="width: 100%; border-collapse: collapse; margin-top: 16px;">
            <tr>
                <td style="width: 55%;"></td>
                <td style="width: 45%; text-align: center;">
                    <div><strong>BAZNAS Kab. Sumbawa</strong></div>
                    <div><strong>Ketua,</strong></div>
                    <div style="height: 58px;"></div>
                    <div><strong>{{ $namaKetua }}</strong></div>
                </td>
            </tr>
        </table>
    @else
        <div class="title">
            <h2>SURAT REKOMENDASI {{ strtoupper($rek->tujuan_instansi ?: 'PENYALURAN BANTUAN') }}</h2>
            <div>Nomor: {{ $rek->nomor_rekomendasi }}</div>
        </div>

        <p>Berdasarkan hasil verifikasi administrasi dan pertimbangan kelayakan terhadap permohonan bantuan dengan rincian:</p>

        <table class="meta">
            <tr><td width="160">Nomor Registrasi</td><td width="10">:</td><td>{{ $permohonan->nomor_registrasi }}</td></tr>
            <tr><td>Nama Mustahik</td><td>:</td><td><strong>{{ $m->nama_lengkap }}</strong> (NIK: {{ $m->nik }})</td></tr>
            <tr><td>Alamat</td><td>:</td><td>{{ $m->alamat }}, Desa {{ $m->desa->nama_desa ?? '-' }}, Kec. {{ $m->desa->kecamatan->nama_kecamatan ?? '-' }}</td></tr>
            <tr><td>Asnaf / Program</td><td>:</td><td>{{ $m->asnaf->nama_asnaf ?? '-' }} / {{ $permohonan->programBantuan->nama_program }}</td></tr>
            <tr><td>Bentuk Bantuan</td><td>:</td><td>{{ $rek->bentuk_bantuan }}</td></tr>
            <tr><td>Nominal Disetujui</td><td>:</td><td><strong>Rp {{ number_format($rek->nominal_disetujui ?? 0, 0, ',', '.') }}</strong></td></tr>
            <tr><td>Status Persetujuan</td><td>:</td><td><strong>{{ $rek->status_persetujuan }}</strong></td></tr>
        </table>

        <p><strong>Pertimbangan / Isi Rekomendasi:</strong><br>{{ $rek->isi_rekomendasi }}</p>

        <div class="ttd">
            {{ $kop->kota_surat }}, {{ $rek->tanggal_rekomendasi->format('d/m/Y') }}<br>
            {{ $kop->jabatan_penandatangan }},<br><br><br><br>
            <u><strong>{{ $kop->nama_ketua }}</strong></u>
        </div>
    @endif

    @include('pdf.partials.footer')
</body>
</html>
