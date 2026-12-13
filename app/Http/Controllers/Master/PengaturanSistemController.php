<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\NotifikasiLog;
use App\Models\SystemSetting;
use App\Services\AdminNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PengaturanSistemController extends Controller
{
    public function index(): View
    {
        $setting = SystemSetting::firstOrCreate([], [
            'app_name' => 'SopoData',
            'app_subtitle' => 'BAZNAS Kab. Sumbawa',
            'app_version' => 'v2.4.0',
            'header_color' => '#005331',
            'footer_text' => 'SopoData — Sistem Operasional Data & Penyaluran BAZNAS Kabupaten Sumbawa',
            'notifikasi_aktif' => true,
            'api_secret_key' => 'SOPO-'.strtoupper(Str::random(24)),
        ]);

        $logs = NotifikasiLog::latest()->take(20)->get();

        return view('master.pengaturan-sistem.index', compact('setting', 'logs'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'app_subtitle' => ['required', 'string', 'max:150'],
            'app_version' => ['required', 'string', 'max:30'],
            'header_color' => ['required', 'string', 'max:20'],
            'footer_text' => ['required', 'string', 'max:255'],
            'webhook_url' => ['nullable', 'url', 'max:255'],
            'whatsapp_gateway_url' => ['nullable', 'url', 'max:255'],
            'whatsapp_api_token' => ['nullable', 'string', 'max:255'],
            'api_secret_key' => ['required', 'string', 'max:100'],
            'pleno_hari' => ['required', 'integer', 'between:1,7'],
            'closing_hari' => ['required', 'integer', 'between:1,7'],
            'closing_jam_mulai' => ['required', 'date_format:H:i'],
            'google_login_mode' => ['nullable', 'in:both,staff_google_only,google_only'],
            'google_client_id' => ['nullable', 'string', 'max:255'],
            'seo_meta_title' => ['nullable', 'string', 'max:150'],
            'seo_meta_description' => ['nullable', 'string', 'max:500'],
            'seo_meta_keywords' => ['nullable', 'string', 'max:255'],
            'site_logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'site_favicon' => ['nullable', 'file', 'mimes:png,ico,svg,webp,jpg,jpeg', 'max:1024'],
            'seo_og_image' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $setting = SystemSetting::firstOrFail();

        $fileUpdates = [];
        foreach ([
            'site_logo' => ['column' => 'site_logo_path', 'remove' => 'remove_site_logo'],
            'site_favicon' => ['column' => 'site_favicon_path', 'remove' => 'remove_site_favicon'],
            'seo_og_image' => ['column' => 'seo_og_image_path', 'remove' => 'remove_seo_og_image'],
        ] as $input => $meta) {
            $col = $meta['column'];
            if ($request->boolean($meta['remove']) && $setting->{$col}) {
                Storage::disk('public')->delete($setting->{$col});
                $fileUpdates[$col] = null;
            }
            if ($request->hasFile($input)) {
                if ($setting->{$col}) {
                    Storage::disk('public')->delete($setting->{$col});
                }
                $fileUpdates[$col] = $request->file($input)->store('branding', 'public');
            }
        }

        $data = collect($validated)->except(['site_logo', 'site_favicon', 'seo_og_image'])->all();

        $setting->update($data + $fileUpdates + [
            'notifikasi_aktif' => $request->boolean('notifikasi_aktif'),
            'notif_registrasi' => $request->boolean('notif_registrasi'),
            'notif_pleno' => $request->boolean('notif_pleno'),
            'notif_closing' => $request->boolean('notif_closing'),
            'notif_dana_amil' => $request->boolean('notif_dana_amil'),
            'notif_sppd' => $request->boolean('notif_sppd'),
            'pleno_buka_darurat' => $request->boolean('pleno_buka_darurat'),
            'closing_buka_darurat' => $request->boolean('closing_buka_darurat'),
            'google_login_enabled' => $request->boolean('google_login_enabled'),
            'google_login_mode' => $validated['google_login_mode'] ?? 'both',
            'google_client_id' => trim((string) ($validated['google_client_id'] ?? '')),
            'seo_robots_index' => $request->boolean('seo_robots_index'),
        ]);

        return back()->with('success', 'Pengaturan dasar sistem & API notifikasi berhasil disimpan.');
    }

    public function regenerateKey(): RedirectResponse
    {
        $setting = SystemSetting::firstOrFail();
        $setting->update(['api_secret_key' => 'SOPO-'.strtoupper(Str::random(24))]);

        return back()->with('success', 'API Secret Key baru berhasil dibuat.');
    }

    public function testNotif(): RedirectResponse
    {
        AdminNotificationService::dispatch(
            'test',
            'Tes Notifikasi Sistem',
            'Pengujian notifikasi administrasi SopoData berhasil dijalankan pada '.now()->format('d/m/Y H:i').'.',
            route('master.sistem.index')
        );

        return back()->with('success', 'Tes notifikasi berhasil dikirim. Periksa lonceng notifikasi di header atau log di bawah.');
    }
}
