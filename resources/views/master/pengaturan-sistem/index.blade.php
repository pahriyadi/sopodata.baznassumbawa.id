@extends('layouts.app')

@section('title', 'Pengaturan Sistem & API — SopoData')
@section('header', 'Pengaturan Dasar Sistem & API Notifikasi')

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        <form method="POST" action="{{ route('master.sistem.update') }}" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white p-6 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <h2 class="text-sm font-bold text-slate-900">1. Identitas, Tema Header, Versi &amp; Footer</h2>
                <p class="text-xs text-slate-500">Pengaturan tampilan dasar yang muncul di sidebar, header, dan footer aplikasi.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-3 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700">Nama Aplikasi *</label>
                    <input type="text" name="app_name" value="{{ old('app_name', $setting->app_name) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Sub-Judul Instansi *</label>
                    <input type="text" name="app_subtitle" value="{{ old('app_subtitle', $setting->app_subtitle) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Versi Aplikasi *</label>
                    <input type="text" name="app_version" value="{{ old('app_version', $setting->app_version) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700">Warna Utama Header &amp; Brand *</label>
                    <div class="mt-1 flex items-center gap-2">
                        <input type="color" name="header_color" value="{{ old('header_color', $setting->header_color) }}" class="h-10 w-14 cursor-pointer rounded-lg border border-slate-300 p-1">
                        <div class="flex flex-wrap gap-1.5 text-[11px]">
                            <button type="button" onclick="document.querySelector('[name=header_color]').value='#005331'" class="rounded border border-slate-200 bg-[#005331] px-2 py-1 text-white">Hijau BAZNAS</button>
                            <button type="button" onclick="document.querySelector('[name=header_color]').value='#0f766e'" class="rounded border border-slate-200 bg-[#0f766e] px-2 py-1 text-white">Teal</button>
                            <button type="button" onclick="document.querySelector('[name=header_color]').value='#1e293b'" class="rounded border border-slate-200 bg-[#1e293b] px-2 py-1 text-white">Slate Gelap</button>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Teks Footer Aplikasi *</label>
                    <input type="text" name="footer_text" value="{{ old('footer_text', $setting->footer_text) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 text-xs">
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2">
                    <label class="block font-semibold text-slate-700">Logo Website (PNG/JPG/SVG/WebP, maks 2MB)</label>
                    @if ($setting->site_logo_path)
                        <div class="flex items-center gap-3">
                            <img src="{{ asset('storage/'.$setting->site_logo_path) }}" alt="Logo Website" class="h-12 w-12 rounded-lg border border-slate-200 bg-white object-contain p-1">
                            <label class="inline-flex items-center gap-1.5 text-[11px] text-rose-700 cursor-pointer">
                                <input type="checkbox" name="remove_site_logo" value="1" class="rounded border-slate-300 text-rose-600">
                                Hapus logo saat simpan
                            </label>
                        </div>
                    @endif
                    <input type="file" name="site_logo" accept=".png,.jpg,.jpeg,.webp,.svg" class="block w-full text-[11px] text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100">
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2">
                    <label class="block font-semibold text-slate-700">Favicon Tab Browser (ICO/PNG/SVG, maks 1MB)</label>
                    @if ($setting->site_favicon_path)
                        <div class="flex items-center gap-3">
                            <img src="{{ asset('storage/'.$setting->site_favicon_path) }}" alt="Favicon" class="h-9 w-9 rounded-lg border border-slate-200 bg-white object-contain p-1">
                            <label class="inline-flex items-center gap-1.5 text-[11px] text-rose-700 cursor-pointer">
                                <input type="checkbox" name="remove_site_favicon" value="1" class="rounded border-slate-300 text-rose-600">
                                Hapus favicon saat simpan
                            </label>
                        </div>
                    @endif
                    <input type="file" name="site_favicon" accept=".ico,.png,.svg,.webp,.jpg,.jpeg" class="block w-full text-[11px] text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100">
                </div>
            </div>

            <hr class="border-slate-200">

            <div>
                <h2 class="text-sm font-bold text-slate-900">2. API Notifikasi Administrasi</h2>
                <p class="text-xs text-slate-500">Kirim notifikasi otomatis ke lonceng aplikasi, Webhook, dan WhatsApp Gateway setiap ada aktivitas administrasi.</p>
            </div>

            <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 text-xs space-y-3">
                <label class="flex items-center gap-2 font-bold text-[#005331]">
                    <input type="checkbox" name="notifikasi_aktif" value="1" @checked($setting->notifikasi_aktif) class="rounded border-slate-300 text-[#00812E]">
                    Aktifkan Sistem Notifikasi Administrasi
                </label>
                <div class="grid gap-2 sm:grid-cols-3 text-slate-700">
                    <label class="inline-flex items-center gap-1.5">
                        <input type="checkbox" name="notif_registrasi" value="1" @checked($setting->notif_registrasi) class="rounded border-slate-300 text-[#00812E]">
                        Registrasi Permohonan
                    </label>
                    <label class="inline-flex items-center gap-1.5">
                        <input type="checkbox" name="notif_pleno" value="1" @checked($setting->notif_pleno) class="rounded border-slate-300 text-[#00812E]">
                        Keputusan Rapat Pleno
                    </label>
                    <label class="inline-flex items-center gap-1.5">
                        <input type="checkbox" name="notif_closing" value="1" @checked($setting->notif_closing) class="rounded border-slate-300 text-[#00812E]">
                        Closing Mingguan
                    </label>
                    <label class="inline-flex items-center gap-1.5">
                        <input type="checkbox" name="notif_dana_amil" value="1" @checked($setting->notif_dana_amil) class="rounded border-slate-300 text-[#00812E]">
                        Pengajuan Dana Amil
                    </label>
                    <label class="inline-flex items-center gap-1.5">
                        <input type="checkbox" name="notif_sppd" value="1" @checked($setting->notif_sppd) class="rounded border-slate-300 text-[#00812E]">
                        Penerbitan SPPD
                    </label>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700">Webhook URL Eksternal (Opsional)</label>
                    <input type="url" name="webhook_url" value="{{ old('webhook_url', $setting->webhook_url) }}" placeholder="https://example.com/webhook/baznas" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">WhatsApp Gateway URL (Opsional)</label>
                    <input type="url" name="whatsapp_gateway_url" value="{{ old('whatsapp_gateway_url', $setting->whatsapp_gateway_url) }}" placeholder="https://api.fonnte.com/send" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">WhatsApp API Token (Opsional)</label>
                    <input type="text" name="whatsapp_api_token" value="{{ old('whatsapp_api_token', $setting->whatsapp_api_token) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">API Secret Key (untuk Endpoint REST API) *</label>
                    <input type="text" name="api_secret_key" value="{{ old('api_secret_key', $setting->api_secret_key) }}" required class="mt-1 w-full rounded-lg border border-slate-300 font-mono px-3 py-2 text-xs">
                </div>
            </div>

            <div class="border-t border-slate-100 pt-5">
                <h2 class="text-sm font-bold text-slate-900">3. Jadwal Operasional Rapat Pleno &amp; Closing Mingguan (Waktu Makassar / WITA)</h2>
                <p class="text-xs text-slate-500">Atur jadwal buka otomatis untuk staf, atau aktifkan buka darurat apabila ada jadwal mendadak. Admin &amp; Pimpinan selalu dapat mengakses kapan saja.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 text-xs">
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                    <div class="font-bold text-slate-800">Jadwal Rapat Pleno</div>
                    <div>
                        <label class="block font-semibold text-slate-700">Hari Buka Rutin</label>
                        <select name="pleno_hari" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            @foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $num => $hari)
                                <option value="{{ $num }}" @selected((int) old('pleno_hari', $setting->pleno_hari ?: 3) === $num)>{{ $hari }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="flex items-center gap-2 font-semibold text-amber-800 cursor-pointer">
                        <input type="checkbox" name="pleno_buka_darurat" value="1" @checked(old('pleno_buka_darurat', $setting->pleno_buka_darurat)) class="rounded border-slate-300 text-amber-600">
                        Buka Darurat Rapat Pleno Sekarang (Jadwal Mendadak)
                    </label>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                    <div class="font-bold text-slate-800">Jadwal Closing Mingguan (WITA)</div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700">Hari Buka</label>
                            <select name="closing_hari" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                                @foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $num => $hari)
                                    <option value="{{ $num }}" @selected((int) old('closing_hari', $setting->closing_hari ?: 4) === $num)>{{ $hari }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700">Jam Buka (WITA)</label>
                            <input type="time" name="closing_jam_mulai" value="{{ old('closing_jam_mulai', $setting->closing_jam_mulai ?: '08:00') }}" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 font-semibold text-amber-800 cursor-pointer">
                        <input type="checkbox" name="closing_buka_darurat" value="1" @checked(old('closing_buka_darurat', $setting->closing_buka_darurat)) class="rounded border-slate-300 text-amber-600">
                        Buka Darurat Closing Mingguan Sekarang (Jadwal Mendadak)
                    </label>
                </div>
            </div>

            <div class="border-t border-slate-200 pt-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-bold text-slate-900">Autentikasi Akun Google (Google Sign-In)</h4>
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $setting->google_login_enabled && $setting->google_client_id ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                        {{ $setting->google_login_enabled && $setting->google_client_id ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold text-slate-800 cursor-pointer">
                    <input type="checkbox" name="google_login_enabled" value="1" @checked(old('google_login_enabled', $setting->google_login_enabled)) class="rounded border-slate-300 text-emerald-700">
                    Aktifkan Login Menggunakan Email Google
                </label>
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Mode Login Google</label>
                        <select name="google_login_mode" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            <option value="both" @selected(old('google_login_mode', $setting->google_login_mode ?: 'both') === 'both')>Fleksibel (Google & Password)</option>
                            <option value="staff_google_only" @selected(old('google_login_mode', $setting->google_login_mode) === 'staff_google_only')>Staf Wajib Google (Admin Boleh Password)</option>
                            <option value="google_only" @selected(old('google_login_mode', $setting->google_login_mode) === 'google_only')>Utamakan Google Saja</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Google OAuth Client ID</label>
                        <input type="text" name="google_client_id" value="{{ old('google_client_id', $setting->google_client_id) }}" placeholder="xxxx.apps.googleusercontent.com" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-mono">
                    </div>
                </div>
                <p class="text-[11px] text-slate-500">Pastikan di Google Cloud Console → <em>Authorized JavaScript origins</em> sudah terdaftar: <code class="rounded bg-slate-100 px-1 py-0.5 font-mono">https://baznassumbawa.id</code>. Hanya email Google yang sudah terdaftar di Manajemen Pengguna yang dapat masuk.</p>
            </div>

            <div class="border-t border-slate-200 pt-4 space-y-3 text-xs">
                <div>
                    <h4 class="text-xs font-bold text-slate-900">Visibilitas Website &amp; SEO (Mesin Pencari &amp; Media Sosial)</h4>
                    <p class="text-[11px] text-slate-500">Mengatur judul, deskripsi pencarian Google, preview tautan saat dibagikan di WhatsApp/Media Sosial (Open Graph), dan izin indeks mesin pencari.</p>
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label class="block font-semibold text-slate-700">SEO Meta Title</label>
                        <input type="text" name="seo_meta_title" value="{{ old('seo_meta_title', $setting->seo_meta_title) }}" placeholder="SopoData — BAZNAS Kabupaten Sumbawa" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">SEO Meta Keywords (pisahkan dengan koma)</label>
                        <input type="text" name="seo_meta_keywords" value="{{ old('seo_meta_keywords', $setting->seo_meta_keywords) }}" placeholder="BAZNAS Sumbawa, SopoData, Zakat, Mustahik, Penyaluran" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">SEO Meta Description</label>
                    <textarea name="seo_meta_description" rows="2" placeholder="Sistem Informasi Manajemen Satu Data dan Layanan Penyaluran Zakat, Infak, dan Sedekah BAZNAS Kabupaten Sumbawa." class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">{{ old('seo_meta_description', $setting->seo_meta_description) }}</textarea>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2">
                    <label class="block font-semibold text-slate-700">Gambar Preview Share / Open Graph (WhatsApp, Facebook, Telegram — disarankan 1200×630 px)</label>
                    @if ($setting->seo_og_image_path)
                        <div class="flex items-center gap-3">
                            <img src="{{ asset('storage/'.$setting->seo_og_image_path) }}" alt="OG Image" class="h-14 w-24 rounded-lg border border-slate-200 bg-white object-cover">
                            <label class="inline-flex items-center gap-1.5 text-[11px] text-rose-700 cursor-pointer">
                                <input type="checkbox" name="remove_seo_og_image" value="1" class="rounded border-slate-300 text-rose-600">
                                Hapus gambar preview saat simpan
                            </label>
                        </div>
                    @endif
                    <input type="file" name="seo_og_image" accept=".png,.jpg,.jpeg,.webp" class="block w-full text-[11px] text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100">
                </div>
                <label class="flex items-center gap-2 font-semibold text-slate-800 cursor-pointer">
                    <input type="checkbox" name="seo_robots_index" value="1" @checked(old('seo_robots_index', $setting->seo_robots_index ?? true)) class="rounded border-slate-300 text-emerald-700">
                    Izinkan Mesin Pencari (Google / Bing) Mengindeks Website Ini (<code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[10px]">index, follow</code>)
                </label>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#005331]">
                    <i data-lucide="save" class="h-4 w-4"></i> Simpan Pengaturan Sistem
                </button>
            </div>
        </form>
    </div>

    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs space-y-3">
            <h3 class="text-sm font-bold text-slate-900">Dokumentasi Endpoint REST API</h3>
            <p class="text-slate-500">Gunakan header <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono">Authorization: Bearer {{ $setting->api_secret_key }}</code> atau <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono">X-API-Key</code>.</p>
            <div class="space-y-2 rounded-xl bg-slate-900 p-3 font-mono text-[11px] text-emerald-300">
                <div><span class="text-amber-300">GET</span> /api/v1/health</div>
                <div><span class="text-amber-300">GET</span> /api/v1/notifikasi</div>
                <div><span class="text-sky-300">POST</span> /api/v1/notifikasi/test</div>
            </div>
            <div class="flex flex-wrap gap-2 pt-1">
                <form method="POST" action="{{ route('master.sistem.test-notif') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-slate-800 px-3 py-2 font-semibold text-white hover:bg-slate-900">Kirim Tes Notifikasi</button>
                </form>
                <form method="POST" action="{{ route('master.sistem.regenerate-key') }}" onsubmit="return confirm('Buat ulang API Secret Key?')">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 font-semibold text-slate-700 hover:bg-slate-50">Buat Ulang Key</button>
                </form>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Log Notifikasi Terbaru</h3>
            <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                @forelse ($logs as $log)
                    <div class="py-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-900">{{ $log->title }}</span>
                            <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $log->status === 'sent' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">{{ $log->channel }}</span>
                        </div>
                        <div class="mt-0.5 text-[11px] text-slate-500">{{ $log->message }}</div>
                        <div class="mt-0.5 text-[10px] text-slate-400">{{ $log->created_at->diffForHumans() }}</div>
                    </div>
                @empty
                    <div class="py-4 text-center text-slate-500">Belum ada log notifikasi.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
