<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\DataTableHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(): View
    {
        $today = now('Asia/Makassar')->toDateString();

        $totalHariIni = ActivityLog::whereDate('created_at', $today)->count();
        $loginHariIni = ActivityLog::whereDate('created_at', $today)->whereIn('event', ['LOGIN', 'LOGIN_GOOGLE'])->count();
        $ubahHariIni = ActivityLog::whereDate('created_at', $today)->whereIn('event', ['CREATE', 'UPDATE'])->count();
        $hapusHariIni = ActivityLog::whereDate('created_at', $today)->where('event', 'DELETE')->count();

        $modules = ActivityLog::query()->select('module')->distinct()->orderBy('module')->pluck('module');
        $events = ['LOGIN', 'LOGIN_GOOGLE', 'LOGOUT', 'CREATE', 'UPDATE', 'DELETE'];
        $users = User::orderBy('name')->get(['id', 'name']);

        return view('audit-log.index', compact(
            'totalHariIni',
            'loginHariIni',
            'ubahHariIni',
            'hapusHariIni',
            'modules',
            'events',
            'users'
        ));
    }

    public function data(Request $request): JsonResponse
    {
        $awal = $request->query('tanggal_awal');
        $akhir = $request->query('tanggal_akhir');
        $module = $request->query('module');
        $event = $request->query('event');
        $userId = $request->query('user_id');

        $query = ActivityLog::query()
            ->when($awal && $akhir, fn ($q) => $q->whereBetween('created_at', [$awal.' 00:00:00', $akhir.' 23:59:59']))
            ->when($module, fn ($q) => $q->where('module', $module))
            ->when($event, fn ($q) => $q->where('event', $event))
            ->when($userId, fn ($q) => $q->where('user_id', $userId));

        return DataTableHelper::make(
            $request,
            $query,
            ['user_name', 'user_role', 'event', 'module', 'description', 'ip_address'],
            ['created_at', 'user_name', 'event', 'module', 'description', null],
            function (ActivityLog $log) {
                return [
                    'id' => $log->id,
                    'tanggal' => $log->created_at?->timezone('Asia/Makassar')->format('d/m/Y') ?? '-',
                    'waktu' => $log->created_at?->timezone('Asia/Makassar')->format('H:i:s').' WITA',
                    'user_name' => $log->user_name ?: 'Sistem',
                    'user_role' => $log->user_role ?: '-',
                    'event' => $log->event,
                    'module' => $log->module,
                    'description' => $log->description,
                    'http_method' => $log->http_method ?: '-',
                    'url' => $log->url ?: '-',
                    'ip_address' => $log->ip_address ?: '-',
                    'user_agent' => $log->user_agent ?: '-',
                    'meta' => $log->meta ?: [],
                ];
            }
        );
    }

    public function prune(): RedirectResponse
    {
        abort_unless(auth()->user()?->hasRole('Super Admin'), 403, 'Hanya Super Admin yang dapat membersihkan log lama.');

        $deleted = ActivityLog::where('created_at', '<', now()->subDays(90))->delete();

        return back()->with('success', "Berhasil membersihkan {$deleted} log aktivitas yang lebih dari 90 hari.");
    }
}
