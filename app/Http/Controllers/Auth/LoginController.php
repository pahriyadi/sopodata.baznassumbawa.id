<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        $setting = SystemSetting::first();
        $googleLoginEnabled = (bool) ($setting?->google_login_enabled ?? false);
        $googleClientId = trim((string) ($setting?->google_client_id ?? ''));
        $isGoogleAuthActive = $googleLoginEnabled && $googleClientId !== '';
        $googleLoginMode = $isGoogleAuthActive ? ($setting?->google_login_mode ?: 'both') : 'both';

        return view('auth.login', compact(
            'googleLoginEnabled',
            'googleClientId',
            'isGoogleAuthActive',
            'googleLoginMode'
        ));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['login']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $loginField = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $setting = SystemSetting::first();
        $isGoogleAuthActive = (bool) ($setting?->google_login_enabled ?? false)
            && trim((string) ($setting?->google_client_id ?? '')) !== '';
        $googleLoginMode = $isGoogleAuthActive ? ($setting?->google_login_mode ?: 'both') : 'both';

        if ($isGoogleAuthActive && in_array($googleLoginMode, ['staff_google_only', 'google_only'], true)) {
            $candidate = User::where($loginField, $credentials['login'])->first();
            if ($candidate && ! $candidate->hasAnyRole(['Super Admin', 'Admin'])) {
                throw ValidationException::withMessages([
                    'login' => 'Demi keamanan sistem, staf wajib masuk menggunakan tombol Akun Google Resmi yang terdaftar.',
                ]);
            }
        }

        $attempted = Auth::attempt([
            $loginField => $credentials['login'],
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'));

        if (! $attempted) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'login' => 'Kredensial tidak valid atau akun sedang dinonaktifkan.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        AuditLogger::log('LOGIN', 'Autentikasi', 'Login ke sistem menggunakan username/password.', $request, auth()->user());

        return redirect()->intended(route('dashboard'));
    }

    public function loginWithGoogle(Request $request): RedirectResponse
    {
        $request->validate([
            'google_credential' => ['required', 'string'],
        ], [
            'google_credential.required' => 'Token kredensial Google tidak ditemukan.',
        ]);

        $setting = SystemSetting::first();
        $googleClientId = trim((string) ($setting?->google_client_id ?? ''));
        $isGoogleAuthActive = (bool) ($setting?->google_login_enabled ?? false) && $googleClientId !== '';

        if (! $isGoogleAuthActive) {
            return back()->withErrors(['google' => 'Login menggunakan akun Google sedang tidak diaktifkan.']);
        }

        $errorMessage = '';
        $googleUser = $this->verifyGoogleIdToken((string) $request->input('google_credential'), $googleClientId, $errorMessage);

        if (! $googleUser) {
            return back()->withErrors(['google' => $errorMessage ?: 'Verifikasi akun Google gagal.']);
        }

        $user = User::whereRaw('LOWER(email) = ?', [$googleUser['email']])->first();

        if (! $user) {
            return back()->withErrors([
                'google' => "Akun Google ({$googleUser['email']}) belum terdaftar di sistem. Silakan hubungi Administrator untuk mendaftarkan email Anda.",
            ]);
        }

        if (! $user->is_active) {
            return back()->withErrors([
                'google' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Administrator.',
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        AuditLogger::log('LOGIN_GOOGLE', 'Autentikasi', "Login ke sistem menggunakan akun Google ({$googleUser['email']}).", $request, $user);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        if (auth()->check()) {
            AuditLogger::log('LOGOUT', 'Autentikasi', 'Keluar (logout) dari sistem.', $request, auth()->user());
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem.');
    }

    private function verifyGoogleIdToken(string $idToken, string $expectedClientId, string &$errorMessage = ''): ?array
    {
        $idToken = trim($idToken);
        $expectedClientId = trim($expectedClientId);

        if ($idToken === '' || $expectedClientId === '') {
            $errorMessage = 'Token atau Google Client ID belum dikonfigurasi.';
            return null;
        }

        $host = strtolower((string) request()->getHost());
        $isLocalhost = in_array($host, ['localhost', '127.0.0.1'], true) || str_ends_with($host, '.test');

        try {
            $response = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $idToken,
            ]);
        } catch (\Throwable $e) {
            if ($isLocalhost) {
                try {
                    $response = Http::withoutVerifying()->timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
                        'id_token' => $idToken,
                    ]);
                } catch (\Throwable $inner) {
                    $errorMessage = 'Gagal memverifikasi kredensial dengan server Google.';
                    return null;
                }
            } else {
                $errorMessage = 'Gagal memverifikasi kredensial dengan server Google.';
                return null;
            }
        }

        if (! $response->ok()) {
            $errorMessage = 'Gagal memverifikasi kredensial dengan server Google.';
            return null;
        }

        $payload = $response->json();
        if (! is_array($payload) || isset($payload['error'])) {
            $errorMessage = 'Token Google tidak valid atau telah kedaluwarsa.';
            return null;
        }

        if (($payload['aud'] ?? '') !== $expectedClientId) {
            $errorMessage = 'Google Client ID tidak cocok dengan aplikasi ini.';
            return null;
        }

        $iss = $payload['iss'] ?? '';
        if (! in_array($iss, ['accounts.google.com', 'https://accounts.google.com'], true)) {
            $errorMessage = 'Penerbit token (issuer) tidak sah.';
            return null;
        }

        if (isset($payload['exp']) && (int) $payload['exp'] < time()) {
            $errorMessage = 'Sesi login Google telah kedaluwarsa. Silakan coba lagi.';
            return null;
        }

        $emailVerified = $payload['email_verified'] ?? false;
        if (empty($payload['email']) || ! in_array($emailVerified, [true, 'true', '1', 1], true)) {
            $errorMessage = 'Alamat email Google belum terverifikasi.';
            return null;
        }

        return [
            'sub' => (string) ($payload['sub'] ?? ''),
            'email' => strtolower(trim((string) $payload['email'])),
            'name' => trim((string) ($payload['name'] ?? '')),
            'picture' => trim((string) ($payload['picture'] ?? '')),
        ];
    }
}
