<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordActivityLog
{
    private const SKIP_ROUTES = [
        'login',
        'login.attempt',
        'login.google',
        'logout',
        'notifikasi.mark-read',
        'presensi.scan.store',
        'presensi.kiosk.store',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! auth()->check()) {
            return $response;
        }

        $method = strtoupper($request->method());
        if (! in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $response;
        }

        if ($response->getStatusCode() >= 400) {
            return $response;
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if ($routeName !== '' && in_array($routeName, self::SKIP_ROUTES, true)) {
            return $response;
        }

        $event = match ($method) {
            'POST' => 'CREATE',
            'PUT', 'PATCH' => 'UPDATE',
            'DELETE' => 'DELETE',
            default => $method,
        };

        $module = $this->resolveModule($routeName, $request->path());
        $description = $this->buildDescription($event, $module, $routeName, $request->path());

        $payload = AuditLogger::sanitize($request->except(['_token', '_method']));
        $meta = [];
        if ($routeName !== '') {
            $meta['route'] = $routeName;
        }
        if (! empty($payload)) {
            $meta['input'] = array_slice($payload, 0, 20, true);
        }

        AuditLogger::log($event, $module, $description, $request, auth()->user(), $meta);

        return $response;
    }

    private function resolveModule(string $routeName, string $path): string
    {
        $map = [
            'permohonan.' => 'Permohonan',
            'mustahik.' => 'Mustahik',
            'pleno.' => 'Rapat Pleno',
            'closing.' => 'Closing Transaksi',
            'penyaluran-kolektif.' => 'Penyaluran Kolektif',
            'penyaluran.' => 'Penyaluran',
            'dana-amil.' => 'Dana Amil',
            'sppd.' => 'SPPD',
            'berita-acara-kegiatan.' => 'Berita Acara',
            'presensi.' => 'Presensi',
            'master.program.' => 'Master Program & Syarat',
            'master.jenis.' => 'Master Program & Syarat',
            'master.dokumen.' => 'Master Program & Syarat',
            'master.status.' => 'Master Status Berkas',
            'master.sppd.' => 'Master Pegawai',
            'master.users.' => 'Pengguna & RBAC',
            'master.pengaturan-dokumen.' => 'Pengaturan Dokumen',
            'master.sistem.' => 'Pengaturan Sistem',
            'profile.' => 'Profil Pengguna',
            'audit-log.' => 'Log Aktivitas',
        ];

        foreach ($map as $prefix => $label) {
            if (str_starts_with($routeName, $prefix)) {
                return $label;
            }
        }

        return ucfirst(explode('/', trim($path, '/'))[0] ?: 'Sistem');
    }

    private function buildDescription(string $event, string $module, string $routeName, string $path): string
    {
        $verb = match ($event) {
            'CREATE' => 'Menambahkan / menjalankan aksi pada',
            'UPDATE' => 'Memperbarui data pada',
            'DELETE' => 'Menghapus data pada',
            default => 'Mengakses',
        };

        $detail = $routeName !== '' ? $routeName : $path;

        return "{$verb} modul {$module} ({$detail})";
    }
}
