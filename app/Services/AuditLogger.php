<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditLogger
{
    private const SENSITIVE_KEYS = [
        '_token',
        '_method',
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'google_credential',
        'foto_selfie',
        'api_secret_key',
        'whatsapp_api_token',
        'qr_token',
        'pegawai_qr_token',
        'kiosk_token',
    ];

    public static function log(
        string $event,
        string $module,
        string $description,
        ?Request $request = null,
        ?User $user = null,
        array $meta = []
    ): void {
        try {
            $req = $request ?? (app()->runningInConsole() ? null : request());
            $actor = $user ?? auth()->user();

            $roleLabel = null;
            if ($actor) {
                $roles = method_exists($actor, 'getRoleNames') ? $actor->getRoleNames()->implode(', ') : '';
                $roleLabel = $roles !== '' ? Str::limit($roles, 120) : null;
            }

            ActivityLog::create([
                'user_id' => $actor?->id,
                'user_name' => $actor?->name ?? 'Sistem / Tamu',
                'user_role' => $roleLabel,
                'event' => strtoupper(Str::limit($event, 40, '')),
                'module' => Str::limit($module, 80, ''),
                'description' => Str::limit($description, 500),
                'http_method' => $req?->method(),
                'url' => $req ? Str::limit($req->path(), 255, '') : null,
                'ip_address' => $req?->ip(),
                'user_agent' => $req ? Str::limit((string) $req->userAgent(), 255, '') : null,
                'meta' => ! empty($meta) ? self::sanitize($meta) : null,
                'created_at' => now('Asia/Makassar'),
            ]);
        } catch (\Throwable $e) {
            // Jangan sampai kegagalan audit log mengganggu transaksi utama.
        }
    }

    public static function sanitize(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            $lowerKey = Str::lower((string) $key);
            if (in_array($lowerKey, self::SENSITIVE_KEYS, true)) {
                continue;
            }
            if (is_array($value)) {
                $clean[$key] = self::sanitize($value);
            } elseif (is_string($value)) {
                $clean[$key] = str_starts_with($value, 'data:image/')
                    ? '[data-image]'
                    : Str::limit($value, 200);
            } elseif (is_scalar($value) || is_null($value)) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
