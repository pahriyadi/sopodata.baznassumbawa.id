<?php

namespace App\Services;

use App\Models\KeputusanPleno;
use App\Models\NotifikasiLog;
use App\Models\PengajuanDanaAmil;
use App\Models\Permohonan;
use App\Models\Sppd;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;
use Throwable;

class AdminNotificationService
{
    public static function dispatch(
        string $event,
        string $title,
        string $message,
        ?string $url = null,
        ?string $recipient = null
    ): void {
        $setting = SystemSetting::first();
        if ($setting && ! $setting->notifikasi_aktif) {
            return;
        }

        $eventFlagMap = [
            'registrasi' => 'notif_registrasi',
            'pleno' => 'notif_pleno',
            'closing' => 'notif_closing',
            'dana_amil' => 'notif_dana_amil',
            'sppd' => 'notif_sppd',
        ];

        if ($setting && isset($eventFlagMap[$event])) {
            $flag = $eventFlagMap[$event];
            if (! $setting->{$flag}) {
                return;
            }
        }

        NotifikasiLog::create([
            'event' => $event,
            'title' => $title,
            'message' => $message,
            'channel' => 'in_app',
            'recipient' => $recipient ?: 'Admin / Pimpinan',
            'url' => $url,
            'status' => 'sent',
        ]);

        if ($setting && ! empty($setting->webhook_url)) {
            self::sendWebhook($setting->webhook_url, $event, $title, $message, $url);
        }

        if ($setting && ! empty($setting->whatsapp_gateway_url) && ! empty($recipient)) {
            self::sendWhatsApp($setting, $event, $title, $message, $recipient);
        }
    }

    public static function getPendingAdminSummary(): array
    {
        $antreanPleno = Permohonan::whereHas('statusBerkas', fn ($q) => $q->whereIn('kode_status', ['REGISTRASI', 'VERIFIKASI', 'DISPOSISI', 'SURVEY', 'PLENO_PENDING']))->count();
        $siapClosing = KeputusanPleno::where('keputusan', 'Disetujui')
            ->whereHas('permohonan', fn ($q) => $q->whereDoesntHave('closingItem'))
            ->count();
        $siapPenyaluran = Permohonan::whereHas('closingItem')
            ->whereDoesntHave('penyaluran')
            ->count();
        $danaAmilDiajukan = PengajuanDanaAmil::where('status_pengajuan', 'Diajukan')->count();
        $sppdDraft = Sppd::where('status_sppd', 'Draft')->count();

        return [
            'antrean_pleno' => $antreanPleno,
            'siap_closing' => $siapClosing,
            'siap_penyaluran' => $siapPenyaluran,
            'dana_amil_diajukan' => $danaAmilDiajukan,
            'sppd_draft' => $sppdDraft,
            'total_pending' => $antreanPleno + $siapClosing + $siapPenyaluran + $danaAmilDiajukan + $sppdDraft,
        ];
    }

    private static function sendWebhook(string $webhookUrl, string $event, string $title, string $message, ?string $url): void
    {
        try {
            $resp = Http::timeout(4)->post($webhookUrl, [
                'event' => $event,
                'title' => $title,
                'message' => $message,
                'url' => $url,
                'sent_at' => now()->toIso8601String(),
            ]);

            NotifikasiLog::create([
                'event' => $event,
                'title' => $title,
                'message' => $message,
                'channel' => 'webhook',
                'recipient' => $webhookUrl,
                'url' => $url,
                'status' => $resp->successful() ? 'sent' : 'failed',
                'response_body' => mb_substr($resp->body(), 0, 500),
                'read_at' => now(),
            ]);
        } catch (Throwable $e) {
            NotifikasiLog::create([
                'event' => $event,
                'title' => $title,
                'message' => $message,
                'channel' => 'webhook',
                'recipient' => $webhookUrl,
                'url' => $url,
                'status' => 'failed',
                'response_body' => mb_substr($e->getMessage(), 0, 500),
                'read_at' => now(),
            ]);
        }
    }

    private static function sendWhatsApp(SystemSetting $setting, string $event, string $title, string $message, string $recipient): void
    {
        try {
            $client = Http::timeout(4);
            if (! empty($setting->whatsapp_api_token)) {
                $client = $client->withToken($setting->whatsapp_api_token);
            }

            $resp = $client->post($setting->whatsapp_gateway_url, [
                'target' => $recipient,
                'message' => "*{$title}*\n{$message}",
            ]);

            NotifikasiLog::create([
                'event' => $event,
                'title' => $title,
                'message' => $message,
                'channel' => 'whatsapp',
                'recipient' => $recipient,
                'status' => $resp->successful() ? 'sent' : 'failed',
                'response_body' => mb_substr($resp->body(), 0, 500),
                'read_at' => now(),
            ]);
        } catch (Throwable $e) {
            NotifikasiLog::create([
                'event' => $event,
                'title' => $title,
                'message' => $message,
                'channel' => 'whatsapp',
                'recipient' => $recipient,
                'status' => 'failed',
                'response_body' => mb_substr($e->getMessage(), 0, 500),
                'read_at' => now(),
            ]);
        }
    }

    public static function sendDirectWhatsApp(string $phone, string $message, string $event = 'broadcast_ngabar', ?string $url = null): bool
    {
        $setting = SystemSetting::first();
        if (! $setting || empty($setting->whatsapp_gateway_url)) {
            return false;
        }

        try {
            $client = Http::timeout(6);
            if (! empty($setting->whatsapp_api_token)) {
                $client = $client->withToken($setting->whatsapp_api_token);
            }

            $resp = $client->post($setting->whatsapp_gateway_url, [
                'target' => $phone,
                'message' => $message,
            ]);

            $ok = $resp->successful();

            NotifikasiLog::create([
                'event' => $event,
                'title' => 'Broadcast WA Pemberitahuan NGABAR',
                'message' => $message,
                'channel' => 'whatsapp',
                'recipient' => $phone,
                'url' => $url,
                'status' => $ok ? 'sent' : 'failed',
                'response_body' => mb_substr($resp->body(), 0, 500),
                'read_at' => now(),
            ]);

            return $ok;
        } catch (Throwable $e) {
            NotifikasiLog::create([
                'event' => $event,
                'title' => 'Broadcast WA Pemberitahuan NGABAR',
                'message' => $message,
                'channel' => 'whatsapp',
                'recipient' => $phone,
                'url' => $url,
                'status' => 'failed',
                'response_body' => mb_substr($e->getMessage(), 0, 500),
                'read_at' => now(),
            ]);

            return false;
        }
    }
}
