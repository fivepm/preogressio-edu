<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master;
use App\Rules\Turnstile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MasterAuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::guard('master')->check()) {
            return redirect()->route('master.packages.index');
        }

        return view('master.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'username' => strtolower(trim((string) $request->input('username'))),
        ]);

        $throttleKey = 'master-login:'.Str::transliterate(strtolower((string) $request->input('username')).'|'.$request->ip());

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
            'username.required' => 'Username akun master wajib diisi.',
            'password.required' => 'Password akun master wajib diisi.',
            'cf-turnstile-response.required' => 'Silakan selesaikan verifikasi keamanan terlebih dahulu.',
        ]);

        $master = Master::query()->where('username', $validated['username'])->first();

        if (! $master || ! Hash::check($validated['password'], $master->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => 'Username atau password akun master tidak sesuai.',
                ]);
        }

        if (! $master->is_active) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => 'Akun master kamu sedang tidak aktif. Hubungi admin.',
                ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::guard('master')->login($master, false);
        $request->session()->regenerate();

        return redirect()->route('master.packages.index');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('master')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('master.login')
            ->with('status', 'Kamu sudah keluar dari portal master.');
    }
}
