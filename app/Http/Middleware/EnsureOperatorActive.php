<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureOperatorActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $operator = Auth::guard('operator')->user();

        if (! $operator) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Akses operator diperlukan.',
                ], 403);
            }

            return redirect()->route('operator.login');
        }

        $freshOperator = $operator->fresh();

        if (! $freshOperator || ! $freshOperator->is_active) {
            Auth::guard('operator')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Akun operator telah dinonaktifkan.',
                ], 403);
            }

            return redirect()
                ->route('operator.login')
                ->with('error', 'Akun operator telah dinonaktifkan.');
        }

        return $next($request);
    }
}
