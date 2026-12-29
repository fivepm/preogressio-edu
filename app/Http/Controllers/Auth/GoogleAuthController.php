<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (
            ! config('services.google.client_id')
            || ! config('services.google.client_secret')
            || ! config('services.google.redirect')
        ) {
            return redirect()
                ->route('login')
                ->with('error', 'Login dengan Google belum dikonfigurasi. Silakan masuk dengan email dan password.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()
                ->route('login')
                ->with('error', 'Login dengan Google dibatalkan. Silakan coba lagi atau masuk dengan email.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return redirect()
                ->route('login')
                ->with('error', 'Sesi login Google kedaluwarsa. Silakan coba masuk kembali.');
        } catch (Throwable) {
            return redirect()
                ->route('login')
                ->with('error', 'Gagal masuk dengan Google. Silakan coba lagi beberapa saat.');
        }

        $googleId = trim((string) $googleUser->getId());
        $email = strtolower(trim((string) $googleUser->getEmail()));
        $raw = is_array($googleUser->user ?? null) ? $googleUser->user : [];
        $emailVerified = ($raw['email_verified'] ?? $raw['verified_email'] ?? false) === true;

        if ($googleId === '' || $email === '' || ! $emailVerified) {
            return redirect()
                ->route('login')
                ->with('error', 'Email akun Google kamu belum terverifikasi. Gunakan akun Google yang sudah terverifikasi.');
        }

        $user = User::query()->where('google_id', $googleId)->first();

        if (! $user) {
            $user = User::query()->where('email', $email)->first();

            if ($user) {
                if ($user->google_id !== null && $user->google_id !== $googleId) {
                    return redirect()
                        ->route('login')
                        ->with('error', 'Email ini sudah terhubung dengan akun Google lain.');
                }

                if ($user->email_verified_at === null) {
                    $user->forceFill([
                        'google_id' => $googleId,
                        'password' => null,
                        'email_verified_at' => now(),
                    ])->save();

                    EmailOtp::query()
                        ->where('user_id', $user->id)
                        ->where('purpose', EmailOtp::PURPOSE_VERIFY)
                        ->delete();
                } else {
                    $user->forceFill([
                        'google_id' => $googleId,
                    ])->save();
                }
            } else {
                $displayName = trim((string) $googleUser->getName());
                if ($displayName === '') {
                    $displayName = strstr($email, '@', true) ?: 'Peserta Progressio';
                }

                $user = User::query()->create([
                    'name' => $displayName,
                    'email' => $email,
                    'google_id' => $googleId,
                    'phone' => null,
                    'gender' => null,
                    'birth_date' => null,
                    'password' => null,
                    'email_verified_at' => now(),
                ]);
            }
        }

        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();

        $deviceToken = Str::random(60);
        $user->forceFill([
            'active_session_token' => $deviceToken,
        ])->save();
        $request->session()->put('device_token', $deviceToken);

        if (! $user->hasCompletedProfile()) {
            return redirect()
                ->route('profile.complete.show')
                ->with('status', 'Akun Google terhubung. Lengkapi data diri berikut untuk melanjutkan.');
        }

        return redirect()->intended(route('dashboard'));
    }
}
