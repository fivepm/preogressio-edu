<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSingleDevice
{
    public const REJECTED_MESSAGE = 'Akunmu dipakai di perangkat lain.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $sessionToken = $request->session()->get('device_token');
        $activeToken = $user->active_session_token;

        $isValid = is_string($sessionToken)
            && is_string($activeToken)
            && $activeToken !== ''
            && hash_equals($activeToken, $sessionToken);

        if (! $isValid) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => self::REJECTED_MESSAGE,
                ], 401);
            }

            return redirect()
                ->route('login')
                ->with('status', self::REJECTED_MESSAGE);
        }

        return $next($request);
    }
}
