# Rencana Pengembangan Sistem Informasi Manajemen
## SopoData — BAZNAS Kabupaten Sumbawa

> **Dokumen Hidup (*Living Document*)**: Dokumen ini menjadi acuan utama arsitektur, struktur database, alur kerja, dan tahapan pembangunan aplikasi **SopoData BAZNAS Kabupaten Sumbawa**. Setiap ada penambahan fitur, revisi tabel, atau penyesuaian dari lembar dokumen fisik, dokumen ini akan terus diperbarui.

---

## 1. Gambaran Umum & Tech Stack

- **Nama Sistem**: SopoData BAZNAS Kabupaten Sumbawa (Satu Data Terintegrasi)
- **Tujuan**: Menyatukan alur administrasi permohonan, penerbitan dokumen penting, pelacakan progres berkas pemohon, hingga realisasi penyaluran bantuan dalam satu database relasional yang dinamis dan terintegrasi.
- **Tech Stack**:
  - **Backend**: Laravel 11 (PHP 8.2)
  - **Database**: MySQL / MariaDB (XAMPP)
  - **Frontend**: Blade + Tailwind CSS + Alpine.js *(dengan standar keamanan & UI dari `.agents/skills/`)*
  - **Hak Akses (RBAC)**: Spatie Laravel Permission *(atau Role & Permission terstruktur)*
- **Lingkup Modul Awal**:
  1. Autentikasi & Manajemen Pengguna (Login di awal)
  2. Administrasi Layanan & Registrasi Permohonan
  3. Dokumen Penting (Surat Permohonan, Lembar Disposisi, Surat Rekomendasi)
  4. Pelacakan Progres Berkas Publik (untuk Pemohon)
  5. Penyaluran Bantuan & Berita Acara

---

## 2. Alur Kerja Utama (End-to-End)

```mermaid
flowchart LR
    A[Pemohon Datang] --> B[Mengajukan Permohonan]
    B --> C[Admin Melakukan Registrasi]
    C --> D[(Satu Data: Mustahik, Pemohon, Permohonan)]
    D --> E[Cetak Surat Permohonan & Tanda Terima / Kode Tracking]
    E --> F[Lembar Disposisi Pimpinan]
    F --> G[Verifikasi / Survey & Surat Rekomendasi]
    G --> H[Proses Penyaluran Bantuan]
    H --> I[Selesai & Arsip Laporan]
    E -.-> J[Pemohon Cek Progres Berkas Online]
    F -.-> J
    G -.-> J
    H -.-> J
```

### Detail Alur Bagian Administrasi:
1. **Pemohon datang** ke layanan BAZNAS Kabupaten Sumbawa membawa berkas permohonan (beragam jenis permohonan).
2. **Admin melakukan registrasi**:
   - Mengecek apakah **Mustahik** sudah pernah terdaftar (berdasarkan NIK) untuk mencegah duplikasi data dan melihat riwayat bantuan sebelumnya.
   - Mencatat data **Pemohon / Pendamping Bantuan** (bisa mustahik itu sendiri, keluarga, UPZ, atau pendamping lembaga).
   - Memilih **Jenis Permohonan** & **Program Bantuan** (dinamis dari master referensi) serta mengunggah/mencatat kelengkapan berkas.
   - Sistem otomatis menghasilkan **Nomor Registrasi** dan **Kode Tracking** unik.
3. **Output Administrasi & Dokumen**:
   - Data induk **Mustahik** & **Pemohon/Pendamping**.
   - **Surat Permohonan** (arsip & format standar).
   - **Lembar Disposisi** pimpinan.
   - **Surat Rekomendasi** persetujuan bantuan.
4. **Transparansi Progres**:
   - Pemohon dapat memantau **progres berkas administrasinya** secara mandiri melalui halaman Cek Progres (menggunakan Kode Tracking / Nomor Registrasi).

---

## 3. Peta Relasi Database (ERD)

```mermaid
erDiagram
    users ||--o{ permohonans : "meregistrasi"
    users ||--o{ tracking_berkas : "memproses"
    users ||--o{ lembar_disposisis : "mendisposisi"
    users ||--o{ penyalurans : "menyalurkan"

    kecamatans ||--o{ desas : "memiliki"
    desas ||--o{ mustahiks : "domisili"
    desas ||--o{ pemohons : "domisili"

    asnafs ||--o{ mustahiks : "kategori"
    program_bantuans ||--o{ jenis_permohonans : "menaungi"
    program_bantuans ||--o{ permohonans : "program"
    jenis_permohonans ||--o{ permohonans : "jenis"
    status_berkas ||--o{ permohonans : "status_terkini"

    pemohons ||--o{ permohonans : "mengajukan"
    mustahiks ||--o{ permohonans : "penerima_manfaat"

    permohonans ||--o{ lampiran_permohonans : "memiliki"
    permohonans ||--o{ tracking_berkas : "riwayat_progres"
    permohonans ||--o| surat_permohonans : "menghasilkan"
    permohonans ||--o{ lembar_disposisis : "memiliki"
    permohonans ||--o| surat_rekomendasis : "menghasilkan"
    permohonans ||--o| penyalurans : "direalisasikan"
    surat_rekomendasis ||--o| penyalurans : "dasar_penyaluran"
```

---

## 4. Rancangan Tabel Database (Detail Kolom & Foreign Key)

### A. Kelompok Autentikasi & Struktur Organisasi *(Fase Awal)*

#### 1. `jabatans`
Referensi jabatan/bidang untuk struktur user dan tujuan lembar disposisi.
- `id` (PK)
- `kode_jabatan` (VARCHAR 20, UNIQUE)
- `nama_jabatan` (VARCHAR 100) — *contoh: Ketua, Wakil Ketua I, Kabid Penyaluran, Staf Layanan*
- `urutan_hierarki` (INT)
- `is_active` (BOOLEAN, default `true`)
- `timestamps`

#### 2. `users`
Akun petugas internal BAZNAS.
- `id` (PK)
- `name` (VARCHAR 100)
- `username` (VARCHAR 50, UNIQUE)
- `email` (VARCHAR 100, UNIQUE)
- `password` (VARCHAR 255)
- `jabatan_id` (FK -> `jabatans.id`, nullable)
- `no_hp` (VARCHAR 20, nullable)
- `is_active` (BOOLEAN, default `true`)
- `remember_token`, `timestamps`

*(Ditambah tabel standar RBAC: `roles`, `permissions`, `model_has_roles`, `role_has_permissions`)*

---

### B. Kelompok Data Referensi Dinamis *(Master Data)*

#### 3. `kecamatans`
- `id` (PK)
- `kode_kecamatan` (VARCHAR 20, UNIQUE)
- `nama_kecamatan` (VARCHAR 100)
- `timestamps`

#### 4. `desas`
- `id` (PK)
- `kecamatan_id` (FK -> `kecamatans.id`)
- `kode_desa` (VARCHAR 20, nullable)
- `nama_desa` (VARCHAR 100)
- `timestamps`

#### 5. `asnafs`
Referensi 8 golongan penerima zakat.
- `id` (PK)
- `kode_asnaf` (VARCHAR 20, UNIQUE)
- `nama_asnaf` (VARCHAR 50) — *Fakir, Miskin, Amil, Muallaf, Riqab, Gharimin, Fisabilillah, Ibnu Sabil*
- `keterangan` (TEXT, nullable)
- `timestamps`

#### 6. `program_bantuans`
Program strategis BAZNAS Kabupaten Sumbawa.
- `id` (PK)
- `kode_program` (VARCHAR 20, UNIQUE) — *misal: SH (Sumbawa Sehat), CR (Cerdas), MK (Makmur), PD (Peduli), TQ (Taqwa)*
- `nama_program` (VARCHAR 100)
- `deskripsi` (TEXT, nullable)
- `is_active` (BOOLEAN, default `true`)
- `timestamps`

#### 7. `jenis_permohonans`
Macam-macam permohonan yang bisa diajukan pemohon (dinamis).
- `id` (PK)
- `program_bantuan_id` (FK -> `program_bantuans.id`)
- `kode_jenis` (VARCHAR 30, UNIQUE)
- `nama_jenis` (VARCHAR 150) — *misal: Bantuan Biaya Berobat, Beasiswa Mahasiswa, Modal Usaha Mikro, dll.*
- `syarat_dokumen` (JSON/TEXT, nullable) — *daftar persyaratan dokumen yang dibutuhkan*
- `is_active` (BOOLEAN, default `true`)
- `timestamps`

#### 8. `status_berkas`
Referensi tahapan progres berkas yang dinamis (menggerakkan status admin & timeline publik).
- `id` (PK)
- `kode_status` (VARCHAR 30, UNIQUE) — *REGISTRASI, VERIFIKASI, DISPOSISI, SURVEY, REKOMENDASI, PENYALURAN, SELESAI, DITOLAK*
- `nama_status` (VARCHAR 100)
- `urutan` (INT)
- `warna_badge` (VARCHAR 30) — *misal: info, warning, primary, success, danger*
- `keterangan_publik` (VARCHAR 255) — *teks ramah pengguna yang tampil di halaman cek progres pemohon*
- `is_final` (BOOLEAN, default `false`)
- `timestamps`

---

### C. Kelompok Entitas Utama Satu Data *(Subjek)*

#### 9. `mustahiks`
Data induk penerima manfaat (wajib unik per NIK untuk integritas Satu Data).
- `id` (PK)
- `kode_mustahik` (VARCHAR 30, UNIQUE)
- `nik` (CHAR 16, UNIQUE, INDEX)
- `no_kk` (CHAR 16, nullable, INDEX)
- `nama_lengkap` (VARCHAR 150)
- `jenis_kelamin` (ENUM: `L`, `P`)
- `tempat_lahir` (VARCHAR 100, nullable)
- `tanggal_lahir` (DATE, nullable)
- `no_hp` (VARCHAR 20, nullable)
- `alamat` (TEXT)
- `desa_id` (FK -> `desas.id`)
- `asnaf_id` (FK -> `asnafs.id`, nullable)
- `pekerjaan` (VARCHAR 100, nullable)
- `created_by` (FK -> `users.id`)
- `timestamps`, `softDeletes`

#### 10. `pemohons`
Data pemohon atau pendamping bantuan (terpisah dari mustahik karena 1 pendamping/keluarga/UPZ dapat mengajukan untuk lebih dari 1 mustahik).
- `id` (PK)
- `nik` (CHAR 16, nullable, INDEX)
- `nama_lengkap` (VARCHAR 150)
- `no_hp` (VARCHAR 20)
- `alamat` (TEXT, nullable)
- `desa_id` (FK -> `desas.id`, nullable)
- `hubungan_mustahik` (VARCHAR 50) — *Diri Sendiri, Keluarga, Pendamping, UPZ/Lembaga*
- `nama_lembaga` (VARCHAR 150, nullable)
- `created_by` (FK -> `users.id`)
- `timestamps`, `softDeletes`

---

### D. Kelompok Transaksi Administrasi & Progres Berkas

#### 11. `permohonans`
Tabel transaksi utama alur administrasi.
- `id` (PK)
- `nomor_registrasi` (VARCHAR 50, UNIQUE) — *misal: `REG/BAZNAS-SBW/2026/12/0001`*
- `kode_tracking` (VARCHAR 20, UNIQUE, INDEX) — *kode pendek untuk cek progres publik*
- `tanggal_pengajuan` (DATE, INDEX)
- `pemohon_id` (FK -> `pemohons.id`)
- `mustahik_id` (FK -> `mustahiks.id`)
- `jenis_permohonan_id` (FK -> `jenis_permohonans.id`)
- `program_bantuan_id` (FK -> `program_bantuans.id`)
- `perihal` (VARCHAR 255)
- `status_berkas_id` (FK -> `status_berkas.id`) — *status terkini*
- `admin_registrasi_id` (FK -> `users.id`)
- `catatan_admin` (TEXT, nullable)
- `timestamps`, `softDeletes`

#### 12. `lampiran_permohonans`
Checklist dan file dokumen syarat yang dibawa pemohon.
- `id` (PK)
- `permohonan_id` (FK -> `permohonans.id` ON DELETE CASCADE)
- `referensi_dokumen_id` (FK -> `referensi_dokumens.id`, nullable)
- `nama_dokumen` (VARCHAR 150) — *diambil dinamis dari `referensi_dokumens`*
- `file_path` (VARCHAR 255, nullable)
- `is_verified` (BOOLEAN, default `false`)
- `verified_by` (FK -> `users.id`, nullable)
- `verified_at` (TIMESTAMP, nullable)
- `catatan` (VARCHAR 255, nullable)
- `timestamps`

#### 13. `tracking_berkas`
Log setiap perpindahan status berkas. Menjadi sumber data *timeline* progres untuk admin maupun pemohon.
- `id` (PK)
- `permohonan_id` (FK -> `permohonans.id` ON DELETE CASCADE)
- `status_berkas_id` (FK -> `status_berkas.id`)
- `user_id` (FK -> `users.id`) — *petugas yang melakukan aksi*
- `keterangan` (TEXT, nullable)
- `tampil_ke_publik` (BOOLEAN, default `true`)
- `created_at` (TIMESTAMP)

---

### E. Kelompok Dokumen Penting *(Siap Disesuaikan dengan Foto Dokumen)*

#### 14. `surat_permohonans`
Data terstruktur & arsip surat permohonan resmi.
- `id` (PK)
- `permohonan_id` (FK -> `permohonans.id` ON DELETE CASCADE)
- `nomor_surat` (VARCHAR 100, nullable)
- `tanggal_surat` (DATE)
- `asal_surat` (VARCHAR 150, nullable)
- `perihal` (VARCHAR 255)
- `isi_ringkas` (TEXT, nullable)
- `file_scan_path` (VARCHAR 255, nullable)
- `created_by` (FK -> `users.id`)
- `timestamps`

#### 15. `lembar_disposisis`
Lembar disposisi pimpinan untuk tindak lanjut permohonan.
- `id` (PK)
- `permohonan_id` (FK -> `permohonans.id` ON DELETE CASCADE)
- `nomor_agenda` (VARCHAR 100, nullable)
- `tanggal_disposisi` (DATE)
- `dari_user_id` (FK -> `users.id`)
- `kepada_jabatan_id` (FK -> `jabatans.id`, nullable)
- `kepada_user_id` (FK -> `users.id`, nullable)
- `sifat_disposisi` (ENUM: `Biasa`, `Segera`, `Sangat Segera`, `Rahasia`)
- `isi_disposisi` (TEXT)
- `catatan_tindak_lanjut` (TEXT, nullable)
- `status_disposisi` (VARCHAR 50, default `Menunggu`)
- `timestamps`

#### 16. `surat_rekomendasis`
Surat rekomendasi hasil verifikasi/persetujuan sebagai dasar penyaluran.
- `id` (PK)
- `permohonan_id` (FK -> `permohonans.id` ON DELETE CASCADE)
- `nomor_rekomendasi` (VARCHAR 100, UNIQUE)
- `tanggal_rekomendasi` (DATE)
- `nominal_disetujui` (DECIMAL 15,2, nullable)
- `bentuk_bantuan` (VARCHAR 100) — *Tunai, Transfer, Barang, Biaya Pendidikan, dll.*
- `isi_rekomendasi` (TEXT)
- `penandatangan_id` (FK -> `users.id`)
- `status_persetujuan` (ENUM: `Draft`, `Disetujui`, `Ditolak`)
- `timestamps`

---

### F. Kelompok Penyaluran

#### 17. `penyalurans`
Realisasi penyaluran bantuan yang terikat langsung ke permohonan & surat rekomendasi.
- `id` (PK)
- `kode_penyaluran` (VARCHAR 50, UNIQUE)
- `permohonan_id` (FK -> `permohonans.id`)
- `surat_rekomendasi_id` (FK -> `surat_rekomendasis.id`, nullable)
- `mustahik_id` (FK -> `mustahiks.id`)
- `program_bantuan_id` (FK -> `program_bantuans.id`)
- `asnaf_id` (FK -> `asnafs.id`)
- `tanggal_penyaluran` (DATE, INDEX)
- `nominal_disalurkan` (DECIMAL 15,2)
- `metode_penyaluran` (ENUM: `Tunai`, `Transfer`, `Barang`)
- `nama_penerima_aktual` (VARCHAR 150) — *jika diwakilkan oleh pemohon/pendamping*
- `petugas_penyalur_id` (FK -> `users.id`)
- `nomor_berita_acara` (VARCHAR 100, nullable)
- `bukti_foto_path` (VARCHAR 255, nullable)
- `status_penyaluran` (ENUM: `Terjadwal`, `Disalurkan`, `Selesai`)
- `catatan` (TEXT, nullable)
- `timestamps`, `softDeletes`

---

## 5. Roadmap Pembangunan Bertahap

- [x] **Fase 1 — Fondasi & Autentikasi**: Instalasi Laravel 11 (PHP 8.2), konfigurasi database MySQL (`sopodata_baznas`), migrasi tabel inti, Seeder wilayah Sumbawa & 8 Asnaf, serta fitur **Login & Manajemen Role/User**.
- [x] **Fase 2 — Master Data Dinamis**: CRUD Program Bantuan, Jenis Permohonan, Referensi Dokumen Syarat, Status Berkas, dan Pengguna/Jabatan.
- [x] **Fase 3 — Modul Administrasi & Satu Data**: Form Registrasi Permohonan terpadu (cek NIK Mustahik otomatis + data Pemohon/Pendamping + unggah lampiran dinamis), riwayat `tracking_berkas`, dan **Halaman Cek Progres Publik**.
- [x] **Fase 4 — Modul Dokumen Penting**: Implementasi & cetak PDF **Surat Permohonan**, **Lembar Disposisi**, dan **Surat Rekomendasi** *(siap disesuaikan dengan foto dokumen resmi BAZNAS Kabupaten Sumbawa)*.
- [x] **Fase 5 — Modul Penyaluran & Laporan**: Realisasi penyaluran, cetak PDF Berita Acara Penyaluran, serta ringkasan dashboard terpadu.

---

## 6. Hal yang Menunggu Masukan / Lampiran Berikutnya
1. Lampiran foto **Surat Permohonan**, **Lembar Disposisi**, dan **Surat Rekomendasi** (untuk mencocokkan kolom, kop surat, dan tanda tangan secara presisi).
2. Konfirmasi apakah diperlukan tabel tambahan seperti **Survey / Asesmen Lapangan**, **Data UPZ (Unit Pengumpul Zakat)**, atau **Anggaran / RKAT**.

---

## Log Pembaruan Rencana
- **2026-12-02**: Inisiasi `rencana.md` — perancangan awal alur administrasi, pelacakan progres publik, ERD, 17 tabel relasional utama (plus tabel RBAC), dan roadmap 5 fase.
- **2026-12-02 (v1.0 Pondasi Selesai)**: Menambahkan tabel dinamis `referensi_dokumens` & `jenis_permohonan_dokumen`, menyesuaikan kolom `mustahiks` & `permohonans`, membangun seluruh modul Laravel 11 + PHP 8.2 + DomPDF + Spatie Permission, serta memverifikasi alur end-to-end dengan `SopoDataFlowTest` (2/2 test lulus).
- **2026-12-02 (v1.1 Modul Calon Mustahik, Rapat Pleno & Closing Mingguan)**: Memisahkan status `mustahiks` menjadi `calon` (saat registrasi administrasi) dan `resmi` (setelah dipilih cair pada Closing Mingguan Bendahara). Menambahkan tabel `rapat_plenos`, `keputusan_plenos` (`Disetujui`/`Pending`/`Ditolak` + nominal bantuan), `closing_mingguans`, `closing_mingguan_items`, role `Bendahara`, serta PDF daftar pencairan mingguan.
