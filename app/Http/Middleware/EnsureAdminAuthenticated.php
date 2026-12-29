<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('admin_authenticated') !== true) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Akses admin diperlukan.',
                ], 403);
            }

            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
