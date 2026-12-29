<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailOtpVerificationController extends Controller
{
    public function show(Request $request, OtpService $otpService): View|RedirectResponse
    {
        $user = $this->resolvePendingUser($request);

        if (! $user) {
            return redirect()
                ->route('register')
                ->with('error', 'Sesi verifikasi tidak ditemukan. Silakan daftar atau masuk kembali.');
        }

        return view('auth.verify-otp', [
            'email' => $user->email,
            'cooldown' => $otpService->remainingResendCooldown($user, EmailOtp::PURPOSE_VERIFY),
        ]);
    }

    public function verify(Request $request, OtpService $otpService): RedirectResponse
    {
        $user = $this->resolvePendingUser($request);

        if (! $user) {
            return redirect()
                ->route('register')
                ->with('error', 'Sesi verifikasi tidak ditemukan. Silakan daftar atau masuk kembali.');
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
            'code.digits' => 'Kode OTP harus terdiri dari 6 angka.',
        ]);

        $result = $otpService->verify($user, EmailOtp::PURPOSE_VERIFY, $validated['code']);

        if ($result === OtpService::STATUS_VALID) {
            $user->forceFill([
                'email_verified_at' => now(),
            ])->save();

            $request->session()->forget('otp_verify_user_id');

            return redirect('/login')
                ->with('status', 'Email berhasil diverifikasi. Silakan masuk dengan akunmu.');
        }

        $message = match ($result) {
            OtpService::STATUS_EXPIRED => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode baru.',
            OtpService::STATUS_TOO_MANY_ATTEMPTS => 'Batas percobaan OTP tercapai. Silakan kirim ulang kode baru.',
            OtpService::STATUS_MISSING => 'Kode OTP tidak ditemukan. Silakan kirim ulang kode baru.',
            default => 'Kode OTP tidak sesuai. Periksa kembali email kamu.',
        };

        return back()->withErrors(['code' => $message]);
    }

    public function resend(Request $request, OtpService $otpService): RedirectResponse
    {
        $user = $this->resolvePendingUser($request);

        if (! $user) {
            return redirect()
                ->route('register')
                ->with('error', 'Sesi verifikasi tidak ditemukan. Silakan daftar atau masuk kembali.');
        }

        $result = $otpService->send($user, EmailOtp::PURPOSE_VERIFY);

        if (! $result['sent']) {
            return back()->with('error', "Tunggu {$result['retry_after']} detik sebelum mengirim ulang kode OTP.");
        }

        return back()->with('status', 'Kode OTP baru telah dikirim ke email kamu.');
    }

    private function resolvePendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('otp_verify_user_id');

        if (! $userId) {
            return null;
        }

        $user = User::query()->find($userId);

        if (! $user || $user->email_verified_at !== null) {
            $request->session()->forget('otp_verify_user_id');

            return null;
        }

        return $user;
    }
}
