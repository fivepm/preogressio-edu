<?php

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
