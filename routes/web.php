<?php

use App\Http\Controllers\Auth\EmailOtpVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $landing = config('landing');
    $rawNumber = (string) ($landing['contact']['whatsapp_number'] ?? '');
    $digits = preg_replace('/\D+/', '', $rawNumber);
    $defaultMessage = (string) ($landing['contact']['whatsapp_default_message'] ?? '');

    $waUrl = static function (?string $message = null) use ($digits, $defaultMessage): string {
        $text = rawurlencode($message ?: $defaultMessage);

        if ($digits !== '' && ! str_contains($rawNumber = (string) config('landing.contact.whatsapp_number'), '[ISI')) {
            return "https://wa.me/{$digits}?text={$text}";
        }

        return "https://wa.me/?text={$text}";
    };

    return view('pages.landing', [
        'landing' => $landing,
        'waUrl' => $waUrl,
    ]);
})->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/verifikasi-otp', [EmailOtpVerificationController::class, 'show'])->name('verification.otp.show');
    Route::post('/verifikasi-otp', [EmailOtpVerificationController::class, 'verify'])->name('verification.otp.verify');
    Route::post('/verifikasi-otp/kirim-ulang', [EmailOtpVerificationController::class, 'resend'])->name('verification.otp.resend');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/lupa-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/lupa-password', [ForgotPasswordController::class, 'sendOtp'])->name('password.email');
    Route::get('/reset-password', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->name('password.reset.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
