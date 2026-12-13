<?php

namespace Database\Seeders;

use App\Models\Asnaf;
use App\Models\Desa;
use App\Models\Jabatan;
use App\Models\JenisPermohonan;
use App\Models\Kecamatan;
use App\Models\PengaturanDokumen;
use App\Models\ProgramBantuan;
use App\Models\ReferensiDokumen;
use App\Models\StatusBerkas;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Roles
        $roles = [
            'Super Admin',
            'Admin',
            'Admin Layanan',
            'Pimpinan',
            'Bidang Administrasi',
            'Bidang Penyaluran',
            'Bendahara Dana Amil',
            'Bendahara Dana APBD dan Bantuan',
            'Verifikator',
            'Bendahara',
            'Tim Penyaluran',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }

        // 2. Jabatans
        $jabatans = [
            ['kode_jabatan' => 'KETUA', 'nama_jabatan' => 'Ketua BAZNAS Kab. Sumbawa', 'urutan_hierarki' => 1],
            ['kode_jabatan' => 'WAKA-1', 'nama_jabatan' => 'Wakil Ketua I', 'urutan_hierarki' => 2],
            ['kode_jabatan' => 'WAKA-2', 'nama_jabatan' => 'Wakil Ketua II', 'urutan_hierarki' => 3],
            ['kode_jabatan' => 'WAKA-3', 'nama_jabatan' => 'Wakil Ketua III', 'urutan_hierarki' => 4],
            ['kode_jabatan' => 'WAKA-4', 'nama_jabatan' => 'Wakil Ketua IV', 'urutan_hierarki' => 5],
            ['kode_jabatan' => 'SEKRETARIS', 'nama_jabatan' => 'Sekretaris', 'urutan_hierarki' => 6],
            ['kode_jabatan' => 'P3-IMAS', 'nama_jabatan' => 'Kabid P3-IMAS', 'urutan_hierarki' => 7],
            ['kode_jabatan' => 'P2-AMU', 'nama_jabatan' => 'Kabid P2-AMU', 'urutan_hierarki' => 8],
            ['kode_jabatan' => 'KAPEL', 'nama_jabatan' => 'Kepala Pelaksana', 'urutan_hierarki' => 9],
            ['kode_jabatan' => 'ADM-LYN', 'nama_jabatan' => 'Staf Administrasi & Layanan', 'urutan_hierarki' => 10],
            ['kode_jabatan' => 'BENDAHARA', 'nama_jabatan' => 'Bendahara Pengeluaran', 'urutan_hierarki' => 11],
            ['kode_jabatan' => 'STF-PNY', 'nama_jabatan' => 'Staf Penyaluran & Asesmen', 'urutan_hierarki' => 12],
        ];

        foreach ($jabatans as $jab) {
            Jabatan::firstOrCreate(['kode_jabatan' => $jab['kode_jabatan']], $jab);
        }

        $jabKetua = Jabatan::where('kode_jabatan', 'KETUA')->first();
        $jabKapel = Jabatan::where('kode_jabatan', 'KAPEL')->first();
        $jabLayanan = Jabatan::where('kode_jabatan', 'ADM-LYN')->first();
        $jabPenyaluran = Jabatan::where('kode_jabatan', 'STF-PNY')->first();

        // 3. Default Users
        $admin = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator SopoData',
                'email' => 'admin@baznassumbawa.id',
                'password' => Hash::make('password'),
                'jabatan_id' => $jabKapel?->id,
                'no_hp' => '081234567890',
                'is_active' => true,
            ]
        );
        $admin->syncRoles(['Super Admin']);

        $layanan = User::firstOrCreate(
            ['username' => 'layanan'],
            [
                'name' => 'Staf Layanan Administrasi',
                'email' => 'layanan@baznassumbawa.id',
                'password' => Hash::make('password'),
                'jabatan_id' => $jabLayanan?->id,
                'no_hp' => '081234567891',
                'is_active' => true,
            ]
        );
        $layanan->syncRoles(['Admin Layanan']);

        $pimpinan = User::firstOrCreate(
            ['username' => 'pimpinan'],
            [
                'name' => 'Pimpinan BAZNAS Sumbawa',
                'email' => 'pimpinan@baznassumbawa.id',
                'password' => Hash::make('password'),
                'jabatan_id' => $jabKetua?->id,
                'no_hp' => '081234567892',
                'is_active' => true,
            ]
        );
        $pimpinan->syncRoles(['Pimpinan']);

        $penyaluran = User::firstOrCreate(
            ['username' => 'penyaluran'],
            [
                'name' => 'Tim Penyaluran Bantuan',
                'email' => 'penyaluran@baznassumbawa.id',
                'password' => Hash::make('password'),
                'jabatan_id' => $jabPenyaluran?->id,
                'no_hp' => '081234567893',
                'is_active' => true,
            ]
        );
        $penyaluran->syncRoles(['Tim Penyaluran']);

        $jabBendahara = Jabatan::where('kode_jabatan', 'BENDAHARA')->first();
        $bendahara = User::firstOrCreate(
            ['username' => 'bendahara'],
            [
                'name' => 'Bendahara BAZNAS Sumbawa',
                'email' => 'bendahara@baznassumbawa.id',
                'password' => Hash::make('password'),
                'jabatan_id' => $jabBendahara?->id,
                'no_hp' => '081234567894',
                'is_active' => true,
            ]
        );
        $bendahara->syncRoles(['Bendahara']);

        // 4. 8 Asnaf
        $asnafs = [
            ['kode_asnaf' => 'FAKIR', 'nama_asnaf' => 'Fakir', 'keterangan' => 'Orang yang hampir tidak memiliki apa-apa sehingga tidak mampu memenuhi kebutuhan pokok hidup'],
            ['kode_asnaf' => 'MISKIN', 'nama_asnaf' => 'Miskin', 'keterangan' => 'Orang yang memiliki harta namun tidak cukup untuk memenuhi kebutuhan dasar hidup'],
            ['kode_asnaf' => 'AMIL', 'nama_asnaf' => 'Amil', 'keterangan' => 'Pihak yang bertugas mengumpulkan dan mendistribusikan zakat'],
            ['kode_asnaf' => 'MUALLAF', 'nama_asnaf' => 'Muallaf', 'keterangan' => 'Orang yang baru masuk Islam yang perlu dikuatkan keimanannya'],
            ['kode_asnaf' => 'RIQAB', 'nama_asnaf' => 'Riqab', 'keterangan' => 'Hamba sahaya atau korban perbudakan / perdagangan manusia'],
            ['kode_asnaf' => 'GHARIMIN', 'nama_asnaf' => 'Gharimin', 'keterangan' => 'Orang yang berhutang untuk memenuhi kebutuhan hidup halal dan tidak sanggup membayarnya'],
            ['kode_asnaf' => 'FISABILILLAH', 'nama_asnaf' => 'Fisabilillah', 'keterangan' => 'Orang yang berjuang di jalan Allah (dakwah, pendidikan, kemaslahatan umat)'],
            ['kode_asnaf' => 'IBNU_SABIL', 'nama_asnaf' => 'Ibnu Sabil', 'keterangan' => 'Musafir yang kehabisan bekal dalam perjalanan yang bukan maksiat'],
        ];

        foreach ($asnafs as $asnaf) {
            Asnaf::firstOrCreate(['kode_asnaf' => $asnaf['kode_asnaf']], $asnaf);
        }

        // 5. Kecamatan & Desa Kabupaten Sumbawa (24 Kecamatan, 165 Desa/Kelurahan)
        $this->call(WilayahSumbawaSeeder::class);

        // 6. Program Bantuan BAZNAS Sumbawa
        $programs = [
            ['kode_program' => 'SH', 'nama_program' => 'Sumbawa Sehat', 'deskripsi' => 'Bantuan kesehatan, pengobatan, dan pendampingan pasien kurang mampu'],
            ['kode_program' => 'CR', 'nama_program' => 'Sumbawa Cerdas', 'deskripsi' => 'Beasiswa pendidikan siswa, santri, dan mahasiswa kurang mampu'],
            ['kode_program' => 'MK', 'nama_program' => 'Sumbawa Makmur', 'deskripsi' => 'Bantuan modal usaha produktif dan pemberdayaan ekonomi mustahik'],
            ['kode_program' => 'PD', 'nama_program' => 'Sumbawa Peduli', 'deskripsi' => 'Bantuan sosial, kebutuhan pokok, bedah rumah, dan tanggap darurat bencana'],
            ['kode_program' => 'TQ', 'nama_program' => 'Sumbawa Taqwa', 'deskripsi' => 'Bantuan dakwah, guru ngaji, marbot, dan sarana ibadah'],
        ];

        foreach ($programs as $prog) {
            ProgramBantuan::firstOrCreate(['kode_program' => $prog['kode_program']], $prog);
        }

        // 7. Referensi Dokumen Dinamis
        $dokumens = [
            ['kode_dokumen' => 'SURAT_PERMOHONAN', 'nama_dokumen' => 'Surat Permohonan Bantuan', 'is_wajib_default' => true],
            ['kode_dokumen' => 'KTP', 'nama_dokumen' => 'Fotokopi KTP Pemohon / Mustahik', 'is_wajib_default' => true],
            ['kode_dokumen' => 'KK', 'nama_dokumen' => 'Fotokopi Kartu Keluarga (KK)', 'is_wajib_default' => true],
            ['kode_dokumen' => 'SKTM', 'nama_dokumen' => 'Surat Keterangan Tidak Mampu (SKTM) dari Desa/Lurah', 'is_wajib_default' => true],
            ['kode_dokumen' => 'KET_SAKIT', 'nama_dokumen' => 'Surat Keterangan Sakit / Rujukan Rumah Sakit', 'is_wajib_default' => false],
            ['kode_dokumen' => 'KET_AKTIF', 'nama_dokumen' => 'Surat Keterangan Aktif Sekolah / Kuliah', 'is_wajib_default' => false],
            ['kode_dokumen' => 'SKU', 'nama_dokumen' => 'Surat Keterangan Usaha', 'is_wajib_default' => false],
            ['kode_dokumen' => 'PROPOSAL_USAHA', 'nama_dokumen' => 'Proposal Rencana Usaha', 'is_wajib_default' => false],
            ['kode_dokumen' => 'FOTO_RUMAH', 'nama_dokumen' => 'Foto Tampak Depan Rumah', 'is_wajib_default' => false],
            ['kode_dokumen' => 'FOTO_USAHA', 'nama_dokumen' => 'Foto Usaha yang Dijalankan', 'is_wajib_default' => false],
        ];

        foreach ($dokumens as $dok) {
            ReferensiDokumen::firstOrCreate(['kode_dokumen' => $dok['kode_dokumen']], $dok);
        }

        $dokMap = ReferensiDokumen::pluck('id', 'kode_dokumen');

        // 8. Jenis Permohonan & Syarat Dokumennya (Dinamis Layanan BAZNAS Sumbawa)
        $jenisList = [
            [
                'kode_program' => 'MK',
                'kode_jenis' => 'MK-GEROBAK',
                'nama_jenis' => 'Permohonan Bantuan Gerobak Usaha',
                'dokumen' => ['SKTM', 'KTP', 'KK', 'SKU', 'FOTO_RUMAH', 'FOTO_USAHA'],
            ],
            [
                'kode_program' => 'MK',
                'kode_jenis' => 'MK-MODAL',
                'nama_jenis' => 'Permohonan Modal Usaha',
                'dokumen' => ['SKTM', 'KTP', 'KK', 'SKU', 'FOTO_RUMAH', 'FOTO_USAHA'],
            ],
            [
                'kode_program' => 'SH',
                'kode_jenis' => 'SH-PASIEN',
                'nama_jenis' => 'Permohonan Bantuan Dana Pendamping Pasien',
                'butuh_rekomendasi_eksternal' => true,
                'butuh_rumah_singgah' => true,
                'dokumen' => ['SURAT_PERMOHONAN', 'KTP', 'KK', 'SKTM', 'KET_SAKIT'],
            ],
            [
                'kode_program' => 'SH',
                'kode_jenis' => 'SH-SINGGAH',
                'nama_jenis' => 'Permohonan Menempati Rumah Singgah BAZNAS Sumbawa di Mataram',
                'butuh_rekomendasi_eksternal' => true,
                'butuh_rumah_singgah' => true,
                'dokumen' => ['SURAT_PERMOHONAN', 'KTP', 'KK', 'KET_SAKIT'],
            ],
            [
                'kode_program' => 'CR',
                'kode_jenis' => 'CR-PENDIDIKAN',
                'nama_jenis' => 'Permohonan Bantuan Pendidikan (Program BAZNAS Sumbawa Cerdas)',
                'dokumen' => ['SURAT_PERMOHONAN', 'KTP', 'KK', 'SKTM', 'KET_AKTIF'],
            ],
            [
                'kode_program' => 'PD',
                'kode_jenis' => 'PD-KEBAKARAN',
                'nama_jenis' => 'Permohonan Bantuan Korban Kebakaran',
                'dokumen' => ['SURAT_PERMOHONAN', 'KTP', 'KK', 'FOTO_RUMAH'],
            ],
            [
                'kode_program' => 'PD',
                'kode_jenis' => 'PD-LAINNYA',
                'nama_jenis' => 'Permohonan Bantuan Lain-lain',
                'dokumen' => ['SURAT_PERMOHONAN', 'KTP', 'KK', 'SKTM'],
            ],
            [
                'kode_program' => 'TQ',
                'kode_jenis' => 'TQ-DAKWAH',
                'nama_jenis' => 'Permohonan Bantuan Sarana Ibadah / Dakwah / Guru Ngaji',
                'dokumen' => ['SURAT_PERMOHONAN', 'KTP', 'KK'],
            ],
        ];

        foreach ($jenisList as $item) {
            $prog = ProgramBantuan::where('kode_program', $item['kode_program'])->first();
            $jp = JenisPermohonan::firstOrCreate(
                ['kode_jenis' => $item['kode_jenis']],
                [
                    'program_bantuan_id' => $prog->id,
                    'nama_jenis' => $item['nama_jenis'],
                    'butuh_rekomendasi_eksternal' => $item['butuh_rekomendasi_eksternal'] ?? false,
                    'butuh_rumah_singgah' => $item['butuh_rumah_singgah'] ?? false,
                    'is_active' => true,
                ]
            );
            $syncData = [];
            foreach ($item['dokumen'] as $kodeDok) {
                if (isset($dokMap[$kodeDok])) {
                    $syncData[$dokMap[$kodeDok]] = ['is_wajib' => true];
                }
            }
            $jp->referensiDokumens()->sync($syncData);
        }

        // 9. Status Berkas Dinamis
        $statuses = [
            ['kode_status' => 'REGISTRASI', 'nama_status' => 'Berkas Diregistrasi (Calon Mustahik)', 'urutan' => 1, 'warna_badge' => 'sky', 'keterangan_publik' => 'Permohonan telah diterima dan diregistrasi sebagai Calon Mustahik oleh Admin Layanan.', 'is_final' => false],
            ['kode_status' => 'VERIFIKASI', 'nama_status' => 'Verifikasi Administrasi', 'urutan' => 2, 'warna_badge' => 'amber', 'keterangan_publik' => 'Kelengkapan dokumen persyaratan sedang diperiksa oleh tim administrasi.', 'is_final' => false],
            ['kode_status' => 'DISPOSISI', 'nama_status' => 'Disposisi Pimpinan', 'urutan' => 3, 'warna_badge' => 'violet', 'keterangan_publik' => 'Berkas permohonan telah diteruskan untuk mendapatkan disposisi pimpinan.', 'is_final' => false],
            ['kode_status' => 'SURVEY', 'nama_status' => 'Asesmen / Verifikasi Lapangan', 'urutan' => 4, 'warna_badge' => 'cyan', 'keterangan_publik' => 'Tim sedang melakukan asesmen / konfirmasi lapangan terhadap calon mustahik.', 'is_final' => false],
            ['kode_status' => 'PLENO_DISETUJUI', 'nama_status' => 'Disetujui Rapat Pleno', 'urutan' => 5, 'warna_badge' => 'indigo', 'keterangan_publik' => 'Permohonan telah dibahas dan disetujui dalam Rapat Pleno Pimpinan.', 'is_final' => false],
            ['kode_status' => 'PLENO_PENDING', 'nama_status' => 'Pending Rapat Pleno', 'urutan' => 6, 'warna_badge' => 'amber', 'keterangan_publik' => 'Permohonan ditunda sementara (pending) untuk pembahasan pada Rapat Pleno berikutnya.', 'is_final' => false],
            ['kode_status' => 'CLOSING_CAIR', 'nama_status' => 'Masuk Closing Mingguan (Siap Cair)', 'urutan' => 7, 'warna_badge' => 'teal', 'keterangan_publik' => 'Permohonan telah masuk daftar pencairan mingguan Bendahara dan tercatat sebagai Mustahik Resmi.', 'is_final' => false],
            ['kode_status' => 'REKOMENDASI', 'nama_status' => 'Surat Rekomendasi Terbit', 'urutan' => 8, 'warna_badge' => 'indigo', 'keterangan_publik' => 'Surat Rekomendasi bantuan telah diterbitkan.', 'is_final' => false],
            ['kode_status' => 'PENYALURAN', 'nama_status' => 'Proses Penyaluran', 'urutan' => 9, 'warna_badge' => 'teal', 'keterangan_publik' => 'Bantuan sedang dijadwalkan / diproses untuk disalurkan kepada mustahik.', 'is_final' => false],
            ['kode_status' => 'SELESAI', 'nama_status' => 'Selesai Disalurkan', 'urutan' => 10, 'warna_badge' => 'emerald', 'keterangan_publik' => 'Bantuan telah resmi disalurkan kepada mustahik dan berita acara telah dicatat.', 'is_final' => true],
            ['kode_status' => 'PLENO_DITOLAK', 'nama_status' => 'Ditolak Rapat Pleno', 'urutan' => 11, 'warna_badge' => 'rose', 'keterangan_publik' => 'Mohon maaf, berdasarkan keputusan Rapat Pleno permohonan belum dapat disetujui.', 'is_final' => true],
            ['kode_status' => 'DITOLAK', 'nama_status' => 'Tidak Memenuhi Syarat', 'urutan' => 12, 'warna_badge' => 'rose', 'keterangan_publik' => 'Mohon maaf, permohonan belum dapat disetujui atau belum memenuhi ketentuan.', 'is_final' => true],
        ];

        foreach ($statuses as $st) {
            StatusBerkas::firstOrCreate(['kode_status' => $st['kode_status']], $st);
        }

        // 10. Pengaturan Dokumen & KOP Default
        PengaturanDokumen::firstOrCreate([], [
            'nama_lembaga' => 'BADAN AMIL ZAKAT NASIONAL (BAZNAS)',
            'nama_daerah' => 'KABUPATEN SUMBAWA',
            'alamat_kop' => 'Jl. Kebayan, Sumbawa Besar, Kab. Sumbawa, Nusa Tenggara Barat',
            'kontak_kop' => 'Email: baznaskab.sumbawa@baznas.go.id | Website: baznassumbawa.id',
            'nama_ketua' => 'Dea Guru Syukri Rahmat, S.Ag., M.M.Inov',
            'jabatan_penandatangan' => 'Ketua BAZNAS Kabupaten Sumbawa',
            'kota_surat' => 'Sumbawa Besar',
        ]);
    }
}
