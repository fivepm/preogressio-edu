<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, OtpService $otpService): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'gender' => $validated['gender'],
            'birth_date' => $validated['birth_date'],
            'password' => $validated['password'],
            'email_verified_at' => null,
        ]);

        $otpService->send($user, EmailOtp::PURPOSE_VERIFY);

        $request->session()->put('otp_verify_user_id', $user->id);

        return redirect()
            ->route('verification.otp.show')
            ->with('status', 'Kode OTP verifikasi telah dikirim ke email kamu. Berlaku selama 5 menit.');
    }
}
