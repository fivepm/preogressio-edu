<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, OtpService $otpService): RedirectResponse
    {
        $throttleKey = $request->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
                ]);
        }

        $validated = $request->validated();
        $user = User::query()->where('email', $validated['email'])->first();

        if (! $user || ! is_string($user->password) || $user->password === '' || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Email atau password tidak sesuai.',
                ]);
        }

        RateLimiter::clear($throttleKey);

        if ($user->email_verified_at === null) {
            $otpService->send($user, EmailOtp::PURPOSE_VERIFY);
            $request->session()->put('otp_verify_user_id', $user->id);

            return redirect()
                ->route('verification.otp.show')
                ->with('status', 'Email kamu belum terverifikasi. Kami telah mengirim kode OTP ke email kamu.');
        }

        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();

        $deviceToken = Str::random(60);
        $user->forceFill([
            'active_session_token' => $deviceToken,
        ])->save();
        $request->session()->put('device_token', $deviceToken);

        return redirect()->intended('/dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $sessionToken = $request->session()->get('device_token');

        if ($user && is_string($sessionToken) && $user->active_session_token === $sessionToken) {
            $user->forceFill(['active_session_token' => null])->save();
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Kamu sudah keluar dari akun.');
    }
}
