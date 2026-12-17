<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect()
    {
        abort_unless(self::enabled(), 404);

        return Socialite::driver('google')->scopes(['openid', 'email', 'profile'])->redirect();
    }

    public function callback(Request $request)
    {
        abort_unless(self::enabled(), 404);

        try {
            $g = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::warning('Login Google gagal: '.$e->getMessage());

            return redirect()->route('login')->withErrors(['email' => 'Login dengan Google gagal. Silakan coba lagi.']);
        }

        $email = strtolower((string) $g->getEmail());
        $verified = (bool) ($g->user['email_verified'] ?? $g->user['verified_email'] ?? false);
        if (! $email || ! $verified) {
            return redirect()->route('login')->withErrors(['email' => 'Email Google Anda belum terverifikasi.']);
        }

        $user = User::where('google_id', $g->getId())->first() ?? User::where('email', $email)->first();

        if ($user) {
            if (! $user->is_active) {
                return redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi support.']);
            }
            // Akun email yang sudah ada otomatis ditautkan, karena Google sudah memverifikasi email tersebut.
            $user->forceFill([
                'google_id' => $user->google_id ?: $g->getId(),
                'avatar_url' => $g->getAvatar(),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        } else {
            $user = User::create([
                'name' => $g->getName() ?: strstr($email, '@', true),
                'email' => $email,
                'google_id' => $g->getId(),
                'avatar_url' => $g->getAvatar(),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            AuditLog::record('user.registered_google', $user);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return blank($user->phone)
            ? redirect()->route('profile.edit')->with('status', 'Selamat datang! Lengkapi nomor WhatsApp Anda agar kami bisa mengirim info layanan.')
            : redirect()->intended(route('dashboard'));
    }
}
