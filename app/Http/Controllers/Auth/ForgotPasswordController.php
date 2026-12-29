<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\User;
use App\Rules\Turnstile;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public const GENERIC_SENT_MESSAGE = 'Jika email terdaftar, kode OTP reset password telah dikirim. Berlaku selama 5 menit.';

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(Request $request, OtpService $otpService): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'cf-turnstile-response' => ['required', 'string', new Turnstile($request->ip())],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'cf-turnstile-response.required' => 'Silakan selesaikan verifikasi keamanan terlebih dahulu.',
        ]);

        $throttleKey = 'password-reset:'.$validated['email'].'|'.$request->ip();

        if (! RateLimiter::tooManyAttempts($throttleKey, 5)) {
            RateLimiter::hit($throttleKey, 60);

            $user = User::query()->where('email', $validated['email'])->first();

            if ($user) {
                $otpService->send($user, EmailOtp::PURPOSE_RESET);
            }
        }

        $request->session()->put('otp_reset_email', $validated['email']);

        return redirect()
            ->route('password.reset.form')
            ->with('status', self::GENERIC_SENT_MESSAGE);
    }

    public function showResetForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('otp_reset_email');

        if (! is_string($email) || $email === '') {
            return redirect()
                ->route('password.request')
                ->with('error', 'Masukkan email terlebih dahulu untuk meminta kode OTP reset password.');
        }

        return view('auth.reset-password', [
            'email' => $email,
        ]);
    }

    public function reset(Request $request, OtpService $otpService): RedirectResponse
    {
        $email = $request->session()->get('otp_reset_email');

        if (! is_string($email) || $email === '') {
            return redirect()
                ->route('password.request')
                ->with('error', 'Sesi reset password tidak ditemukan. Silakan ulangi dari awal.');
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
            'code.digits' => 'Kode OTP harus terdiri dari 6 angka.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            return back()->withErrors([
                'code' => 'Kode OTP tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $result = $otpService->verify($user, EmailOtp::PURPOSE_RESET, $validated['code']);

        if ($result !== OtpService::STATUS_VALID) {
            $message = match ($result) {
                OtpService::STATUS_EXPIRED => 'Kode OTP sudah kedaluwarsa. Silakan minta kode baru.',
                OtpService::STATUS_TOO_MANY_ATTEMPTS => 'Batas percobaan OTP tercapai. Silakan minta kode baru.',
                default => 'Kode OTP tidak valid atau sudah kedaluwarsa.',
            };

            return back()->withErrors(['code' => $message]);
        }

        $user->forceFill([
            'password' => $validated['password'],
            'active_session_token' => Str::random(60),
        ])->save();

        $request->session()->forget('otp_reset_email');

        return redirect()
            ->route('login')
            ->with('status', 'Password berhasil diperbarui. Silakan masuk dengan password baru.');
    }
}
