<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotifikasiLog;
use App\Models\SystemSetting;
use App\Services\AdminNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiApiController extends Controller
{
    public function health(): JsonResponse
    {
        $setting = SystemSetting::first();

        return response()->json([
            'status' => 'ok',
            'app' => $setting?->app_name ?? 'SopoData',
            'version' => $setting?->app_version ?? 'v2.4.0',
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        if (! $this->authorized($request)) {
            return response()->json(['message' => 'Unauthorized API Key.'], 401);
        }

        $limit = min(50, max(5, (int) $request->query('limit', 20)));
        $logs = NotifikasiLog::where('channel', 'in_app')
            ->latest()
            ->take($limit)
            ->get();

        return response()->json([
            'status' => 'ok',
            'pending_summary' => AdminNotificationService::getPendingAdminSummary(),
            'unread_count' => NotifikasiLog::where('channel', 'in_app')->whereNull('read_at')->count(),
            'notifications' => $logs,
        ]);
    }

    public function testDispatch(Request $request): JsonResponse
    {
        if (! $this->authorized($request)) {
            return response()->json(['message' => 'Unauthorized API Key.'], 401);
        }

        $title = (string) $request->input('title', 'Tes Notifikasi API SopoData');
        $message = (string) $request->input('message', 'Pengujian koneksi API notifikasi administrasi BAZNAS Kab. Sumbawa.');

        AdminNotificationService::dispatch('test', $title, $message, route('dashboard'));

        return response()->json([
            'status' => 'ok',
            'message' => 'Notifikasi uji berhasil dikirim dan dicatat.',
        ]);
    }

    public function unreadWeb(): JsonResponse
    {
        $logs = NotifikasiLog::where('channel', 'in_app')
            ->latest()
            ->take(10)
            ->get(['id', 'event', 'title', 'message', 'url', 'read_at', 'created_at']);

        return response()->json([
            'unread_count' => NotifikasiLog::where('channel', 'in_app')->whereNull('read_at')->count(),
            'pending_summary' => AdminNotificationService::getPendingAdminSummary(),
            'items' => $logs->map(fn ($l) => [
                'id' => $l->id,
                'event' => $l->event,
                'title' => $l->title,
                'message' => $l->message,
                'url' => $l->url,
                'is_unread' => is_null($l->read_at),
                'time_ago' => $l->created_at->diffForHumans(),
            ]),
        ]);
    }

    public function markAllReadWeb(): JsonResponse
    {
        NotifikasiLog::where('channel', 'in_app')->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['status' => 'ok']);
    }

    private function authorized(Request $request): bool
    {
        $setting = SystemSetting::first();
        $expected = $setting?->api_secret_key;
        if (empty($expected)) {
            return false;
        }

        $provided = $request->bearerToken() ?: (string) $request->header('X-API-Key', '');

        return hash_equals($expected, $provided);
    }
}
