<?php

namespace Tests\Feature;

use App\Models\Asnaf;
use App\Models\ClosingMingguan;
use App\Models\Desa;
use App\Models\Jabatan;
use App\Models\JenisPermohonan;
use App\Models\KeputusanPleno;
use App\Models\Permohonan;
use App\Models\RapatPleno;
use App\Models\ReferensiDokumen;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SopoDataFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_tracking_and_login_pages_are_accessible(): void
    {
        $this->get(route('public.tracking'))->assertOk();
        $this->get(route('login'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_end_to_end_calon_mustahik_pleno_closing_resmi_and_penyaluran(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $desa = Desa::firstOrFail();
        $asnaf = Asnaf::firstOrFail();
        $jenis = JenisPermohonan::firstOrFail();
        $dok = ReferensiDokumen::firstOrFail();
        $jabatan = Jabatan::firstOrFail();

        // 1. Login
        $this->post(route('login.attempt'), [
            'login' => 'admin',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->actingAs($admin);

        // 2. Registrasi Permohonan -> Calon Mustahik
        $response = $this->post(route('permohonan.store'), [
            'mustahik_nik' => '5204081234560001',
            'mustahik_no_kk' => '5204081234569999',
            'mustahik_nama' => 'Ahmad Sumbawa',
            'mustahik_jk' => 'L',
            'mustahik_alamat' => 'Jl. Diponegoro No. 10',
            'mustahik_desa_id' => $desa->id,
            'pemohon_sama_mustahik' => '1',
            'pemohon_hubungan' => 'Diri Sendiri',
            'tanggal_pengajuan' => date('Y-m-d'),
            'jenis_permohonan_id' => $jenis->id,
            'perihal' => 'Bantuan Biaya Berobat',
            'diagnosa_sakit' => 'Jantung Koroner',
            'tindakan_perawatan' => 'dirujuk',
            'rumah_sakit' => 'RSUD Provinsi NTB (Mataram)',
            'dokumen_ids' => [$dok->id],
        ]);

        $permohonan = Permohonan::firstOrFail();
        $response->assertRedirect(route('permohonan.show', $permohonan));
        $this->assertDatabaseHas('surat_permohonans', [
            'permohonan_id' => $permohonan->id,
            'diagnosa_sakit' => 'Jantung Koroner',
            'rumah_sakit' => 'RSUD Provinsi NTB (Mataram)',
        ]);
        $this->assertDatabaseHas('mustahiks', [
            'nik' => '5204081234560001',
            'status_kepesertaan' => 'calon',
            'kode_mustahik' => null,
        ]);

        // Pastikan tampil di DataTables Calon Mustahik & belum tampil di DataTables Mustahik Resmi
        $this->get(route('mustahik.calon'))->assertOk();
        $this->getJson(route('mustahik.data', ['status' => 'calon']))->assertOk()->assertSee('Ahmad Sumbawa');
        $this->getJson(route('mustahik.data', ['status' => 'resmi']))->assertOk()->assertDontSee('Ahmad Sumbawa');

        // Edit & Update diperbolehkan sebelum Closing/Penyaluran
        $this->get(route('permohonan.edit', $permohonan))->assertOk();
        $this->put(route('permohonan.update', $permohonan), [
            'tanggal_pengajuan' => date('Y-m-d'),
            'jenis_permohonan_id' => $jenis->id,
            'perihal' => 'Bantuan Biaya Berobat',
        ])->assertRedirect(route('permohonan.show', $permohonan));

        // Guard Ketat: Penyaluran HARUS DITOLAK jika belum Rapat Pleno & Closing Mingguan
        $this->post(route('penyaluran.store', $permohonan), [
            'tanggal_penyaluran' => date('Y-m-d'),
            'metode_penyaluran' => 'Tunai',
            'status_penyaluran' => 'Selesai',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseCount('penyalurans', 0);

        // 3. Lembar Disposisi
        $this->post(route('dokumen.disposisi.store', $permohonan), [
            'tanggal_disposisi' => date('Y-m-d'),
            'kepada_jabatan_id' => $jabatan->id,
            'sifat_disposisi' => 'Segera',
            'isi_disposisi' => 'Segera lakukan verifikasi lapangan.',
        ])->assertRedirect();

        // 3b. Rumah Singgah Mataram + 3 Dokumen Preview PDF + Pengaturan Dokumen KOP
        $this->get(route('master.pengaturan-dokumen.index'))->assertOk();
        $this->put(route('master.pengaturan-dokumen.update'), [
            'nama_lembaga' => 'BADAN AMIL ZAKAT NASIONAL (BAZNAS)',
            'nama_daerah' => 'KABUPATEN SUMBAWA',
            'alamat_kop' => 'Jl. Kebayan, Sumbawa Besar',
            'nama_ketua' => 'Dea Guru Syukri Rahmat',
            'jabatan_penandatangan' => 'Ketua BAZNAS Kabupaten Sumbawa',
            'kota_surat' => 'Sumbawa Besar',
        ])->assertRedirect();

        $this->post(route('dokumen.rumah-singgah.save', $permohonan), [
            'nama_penghuni' => 'Ahmad Sumbawa',
            'status_penghuni' => 'Pendamping',
            'hubungan_dengan_pasien' => 'Diri Sendiri',
            'rumah_sakit_rujukan' => 'RSUD Provinsi NTB',
            'nomor_kamar' => 'Kamar 01',
            'tanggal_masuk' => date('Y-m-d'),
            'tanggal_keluar_rencana' => date('Y-m-d', strtotime('+7 days')),
            'tanggal_perpanjangan_sd' => date('Y-m-d', strtotime('+14 days')),
            'alasan_perpanjangan' => 'Kontrol lanjutan pasca operasi',
            'status_hunian' => 'Diperpanjang',
        ])->assertRedirect();

        $this->get(route('pdf.rumah-singgah.formulir', $permohonan))->assertOk();
        $this->get(route('pdf.rumah-singgah.pernyataan', $permohonan))->assertOk();
        $this->get(route('pdf.rumah-singgah.perpanjangan', $permohonan))->assertOk();

        // Toggle aktif/nonaktif jenis permohonan
        $this->patch(route('master.jenis.toggle', $jenis))->assertRedirect();
        $this->assertFalse($jenis->fresh()->is_active);
        $this->patch(route('master.jenis.toggle', $jenis))->assertRedirect();
        $this->assertTrue($jenis->fresh()->is_active);

        // 4. Rapat Pleno -> Putuskan Disetujui + Nominal Bantuan
        $this->post(route('pleno.store'), [
            'tanggal_pleno' => date('Y-m-d'),
            'judul_rapat' => 'Pleno Mingguan I',
        ])->assertRedirect();

        $rapat = RapatPleno::firstOrFail();
        $this->post(route('pleno.decide', $rapat), [
            'permohonan_id' => $permohonan->id,
            'keputusan' => 'Disetujui',
            'asnaf_id' => $asnaf->id,
            'program_bantuan_id' => $jenis->program_bantuan_id,
            'nominal_disetujui' => 1500000,
            'bentuk_bantuan' => 'Uang Tunai',
            'catatan_pleno' => 'Disetujui pleno.',
        ])->assertRedirect();

        $keputusan = KeputusanPleno::firstOrFail();
        $this->assertEquals('Disetujui', $keputusan->keputusan);

        // Masih berstatus calon sebelum Closing Mingguan Bendahara
        $this->assertEquals('calon', $permohonan->mustahik->fresh()->status_kepesertaan);

        // 5. Closing Mingguan Bendahara -> Pilih cair -> Promosi jadi Mustahik Resmi BAZNAS
        $this->post(route('closing.store'), [
            'tanggal_closing' => date('Y-m-d'),
            'periode_awal' => date('Y-m-d'),
            'periode_akhir' => date('Y-m-d'),
            'keputusan_ids' => [$keputusan->id],
        ])->assertRedirect();

        $closing = ClosingMingguan::firstOrFail();
        $this->get(route('closing.pdf', $closing))->assertOk();

        $this->assertDatabaseHas('mustahiks', [
            'nik' => '5204081234560001',
            'status_kepesertaan' => 'resmi',
        ]);
        $this->assertNotNull($permohonan->mustahik->fresh()->kode_mustahik);

        // Sekarang tampil di DataTables Mustahik Resmi
        $this->get(route('mustahik.index'))->assertOk();
        $this->getJson(route('mustahik.data', ['status' => 'resmi']))->assertOk()->assertSee('Ahmad Sumbawa');

        // 6. Penyaluran (otomatis ambil nominal, asnaf, dan penerima dari data Registrasi/Pleno/Closing)
        $this->post(route('penyaluran.store', $permohonan), [
            'tanggal_penyaluran' => date('Y-m-d'),
            'metode_penyaluran' => 'Tunai',
            'status_penyaluran' => 'Selesai',
        ])->assertRedirect();

        $this->assertDatabaseHas('penyalurans', [
            'permohonan_id' => $permohonan->id,
            'nominal_disalurkan' => 1500000,
            'nama_penerima_aktual' => 'Ahmad Sumbawa',
            'status_penyaluran' => 'Selesai',
        ]);

        $this->get(route('penyaluran.show', $permohonan->fresh()->penyaluran))
            ->assertOk()
            ->assertSee('Tahap Administrasi')
            ->assertSee('Keputusan Rapat Pleno')
            ->assertSee('Closing Mingguan Bendahara')
            ->assertSee('Realisasi Penyaluran Akhir');

        $this->get(route('pdf.surat-permohonan', $permohonan))->assertOk();
        $this->get(route('pdf.disposisi', $permohonan))->assertOk();
        $this->get(route('pdf.tracking-card', $permohonan))->assertOk();
        $this->get(route('pdf.berita-acara', $permohonan->fresh()->penyaluran))->assertOk();

        // 6b. Native Vector Blob PDF Preview Viewer (anti-IDM) + Base64 JSON endpoint
        $this->get(route('dokumen.preview', ['type' => 'tracking-card', 'id' => $permohonan->id]))
            ->assertOk()
            ->assertSee('createObjectURL')
            ->assertSee('Download PDF Manual');
        $this->getJson(route('pdf.surat-permohonan', $permohonan->id).'?base64=1')
            ->assertOk()
            ->assertJsonStructure(['filename', 'pdf']);

        // 6c. Server-side DataTables JSON Endpoints
        $this->getJson(route('permohonan.data'))->assertOk()->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
        $this->getJson(route('mustahik.data', ['status' => 'resmi']))->assertOk()->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
        $this->getJson(route('pleno.data'))->assertOk()->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
        $this->getJson(route('closing.data'))->assertOk()->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
        $this->getJson(route('penyaluran.data'))->assertOk()->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

        // Guard Ketat: Edit & Hapus permohonan HARUS DITOLAK setelah Closing/Penyaluran
        $this->put(route('permohonan.update', $permohonan), [
            'tanggal_pengajuan' => date('Y-m-d'),
            'jenis_permohonan_id' => $jenis->id,
            'perihal' => 'Bantuan Biaya Berobat (Revisi)',
        ])->assertRedirect()->assertSessionHas('error');

        $this->delete(route('permohonan.destroy', $permohonan))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->get(route('mustahik.edit', $permohonan->mustahik))->assertOk();

        // 7. Public Tracking Check
        $this->get(route('public.tracking.cek', ['kode' => $permohonan->kode_tracking]))
            ->assertOk()
            ->assertSee('Ahmad Sumbawa')
            ->assertSee('Selesai Disalurkan');
    }
}
