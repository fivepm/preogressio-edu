<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Rules\Turnstile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OperatorAuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::guard('operator')->check()) {
            return redirect()->route('operator.dashboard');
        }

        return view('operator.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'username' => strtolower(trim((string) $request->input('username'))),
        ]);

        $throttleKey = 'operator-login:'.Str::transliterate(strtolower((string) $request->input('username')).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
                ]);
        }

        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'cf-turnstile-response' => ['required', 'string', new Turnstile($request->ip())],
        ], [
            'username.required' => 'Username operator wajib diisi.',
            'password.required' => 'Password operator wajib diisi.',
            'cf-turnstile-response.required' => 'Silakan selesaikan verifikasi keamanan terlebih dahulu.',
        ]);

        $operator = Operator::query()->where('username', $validated['username'])->first();

        if (! $operator || ! Hash::check($validated['password'], $operator->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => 'Username atau password operator tidak sesuai.',
                ]);
        }

        if (! $operator->is_active) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => 'Akun operator kamu sedang tidak aktif. Hubungi admin.',
                ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::guard('operator')->login($operator, false);
        $request->session()->regenerate();

        return redirect()->route('operator.dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('operator')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('operator.login')
            ->with('status', 'Kamu sudah keluar dari panel operator.');
    }
}
