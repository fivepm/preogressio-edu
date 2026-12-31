<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureMasterActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $master = Auth::guard('master')->user();

        if (! $master) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Akses akun master diperlukan.',
                ], 403);
            }

            return redirect()->route('master.login');
        }

        $freshMaster = $master->fresh();

        if (! $freshMaster || ! $freshMaster->is_active) {
            Auth::guard('master')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Akun master telah dinonaktifkan.',
                ], 403);
            }

            return redirect()
                ->route('master.login')
                ->with('error', 'Akun master telah dinonaktifkan.');
        }

        return $next($request);
    }
}
