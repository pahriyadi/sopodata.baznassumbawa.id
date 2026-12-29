<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RoleAccess
{
    public const MENU_GROUPS = [
        'Utama & Laporan' => [
            'dashboard' => 'Dashboard Ringkasan',
            'laporan.keseluruhan' => 'Laporan Lengkap Keseluruhan',
        ],
        'Layanan Mustahik' => [
            'permohonan' => 'Daftar Permohonan',
            'mustahik' => 'Data Mustahik',
        ],
        'Pleno, Closing & Penyaluran' => [
            'pleno' => 'Rapat Pleno',
            'closing' => 'Menu Closing Transaksi',
            'closing.mingguan' => 'Closing Tab Mingguan',
            'closing.harian' => 'Closing Tab Harian',
            'penyaluran' => 'Penyaluran Bantuan',
            'penyaluran-kolektif' => 'Daftar Penyaluran Kolektif',
        ],
        'Dana Amil, SPPD & Dokumentasi' => [
            'dana-amil' => 'Pengajuan Dana Amil',
            'sppd' => 'SPPD (Perjalanan Dinas)',
            'berita-acara-kegiatan' => 'Berita Acara Kegiatan',
            'presensi' => 'Presensi Staf (QR & GPS)',
        ],
        'Pengaturan & Referensi' => [
            'master.program' => 'Program, Jenis & Syarat',
            'master.status' => 'Tahapan Status Berkas',
            'master.sppd' => 'Daftar Pegawai',
            'master.users' => 'Pengguna & Hak Akses (RBAC)',
            'master.pengaturan-dokumen' => 'Pengaturan Dokumen & KOP',
            'master.sistem' => 'Pengaturan Sistem & API',
            'audit-log' => 'Log Aktivitas / Audit Log',
        ],
    ];

    public const MENU_ROLES = [
        'dashboard' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bidang Administrasi', 'Bidang Penyaluran',
            'Bendahara Dana Amil', 'Bendahara Dana APBD dan Bantuan',
            'Verifikator', 'Bendahara', 'Tim Penyaluran',
        ],
        'laporan.keseluruhan' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bidang Penyaluran', 'Bendahara Dana Amil', 'Bendahara Dana APBD dan Bantuan',
        ],
        'permohonan' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bidang Administrasi', 'Bidang Penyaluran', 'Bendahara Dana APBD dan Bantuan',
            'Verifikator',
        ],
        'mustahik' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bidang Penyaluran',
        ],
        'pleno' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
        ],
        'closing' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bendahara Dana Amil', 'Bendahara Dana APBD dan Bantuan',
            'Bendahara',
        ],
        'closing.mingguan' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bendahara Dana APBD dan Bantuan', 'Bendahara',
        ],
        'closing.harian' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bendahara Dana Amil', 'Bendahara',
        ],
        'penyaluran' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bidang Penyaluran', 'Tim Penyaluran',
        ],
        'penyaluran-kolektif' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bidang Administrasi', 'Bidang Penyaluran', 'Bendahara Dana APBD dan Bantuan',
            'Tim Penyaluran',
        ],
        'dana-amil' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bendahara Dana Amil', 'Bendahara',
        ],
        'sppd' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bidang Administrasi',
        ],
        'berita-acara-kegiatan' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bidang Administrasi', 'Bidang Penyaluran',
            'Bendahara Dana Amil', 'Bendahara Dana APBD dan Bantuan',
        ],
        'presensi' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bidang Administrasi',
        ],
        'master.program' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bidang Administrasi', 'Bidang Penyaluran', 'Bendahara Dana APBD dan Bantuan',
        ],
        'master.status' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bendahara Dana APBD dan Bantuan',
        ],
        'master.sppd' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
            'Bidang Administrasi',
        ],
        'master.users' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
        ],
        'master.pengaturan-dokumen' => [
            'Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan',
        ],
        'master.sistem' => [
            'Super Admin',
        ],
        'audit-log' => [
            'Super Admin', 'Admin', 'Pimpinan',
        ],
    ];

    /** @var array<int, array<string, bool>>|null */
    private static ?array $matrixCache = null;

    public static function flushCache(): void
    {
        self::$matrixCache = null;
    }

    /**
     * @return array<int, array<string, bool>>
     */
    public static function getMatrix(): array
    {
        if (self::$matrixCache !== null) {
            return self::$matrixCache;
        }

        if (! Schema::hasTable('role_menu_permissions')) {
            return self::$matrixCache = [];
        }

        $rows = DB::table('role_menu_permissions')->get(['role_id', 'menu_key']);
        $matrix = [];
        foreach ($rows as $row) {
            $matrix[(int) $row->role_id][$row->menu_key] = true;
        }

        return self::$matrixCache = $matrix;
    }

    public static function allMenuKeys(): array
    {
        $keys = [];
        foreach (self::MENU_GROUPS as $items) {
            foreach (array_keys($items) as $key) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    public static function can(?User $user, string $menuKey): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        $matrix = self::getMatrix();
        if (! empty($matrix)) {
            foreach ($user->roles as $role) {
                if (! empty($matrix[(int) $role->id][$menuKey])) {
                    return true;
                }
            }

            return false;
        }

        $allowedRoles = self::MENU_ROLES[$menuKey] ?? null;
        if ($allowedRoles === null) {
            return true;
        }

        return $user->hasAnyRole($allowedRoles);
    }

    public static function canAny(?User $user, array $menuKeys): bool
    {
        foreach ($menuKeys as $key) {
            if (self::can($user, $key)) {
                return true;
            }
        }

        return false;
    }

    public static function menuKeyFromRoute(?string $routeName): ?string
    {
        if (! $routeName) {
            return null;
        }

        $prefixes = [
            'laporan.keseluruhan' => 'laporan.keseluruhan',
            'permohonan.' => 'permohonan',
            'mustahik.' => 'mustahik',
            'pleno.' => 'pleno',
            'pdf.berita-acara-pleno' => 'pleno',
            'closing.' => 'closing',
            'penyaluran-kolektif.' => 'penyaluran-kolektif',
            'penyaluran.' => 'penyaluran',
            'pdf.berita-acara' => 'penyaluran',
            'dana-amil.' => 'dana-amil',
            'sppd.' => 'sppd',
            'berita-acara-kegiatan.' => 'berita-acara-kegiatan',
            'presensi.' => 'presensi',
            'master.program.' => 'master.program',
            'master.status.' => 'master.status',
            'master.sppd.' => 'master.sppd',
            'master.users.' => 'master.users',
            'master.pengaturan-dokumen.' => 'master.pengaturan-dokumen',
            'master.sistem.' => 'master.sistem',
            'audit-log.' => 'audit-log',
        ];

        foreach ($prefixes as $prefix => $menuKey) {
            if (str_starts_with($routeName, $prefix)) {
                return $menuKey;
            }
        }

        return null;
    }
}
