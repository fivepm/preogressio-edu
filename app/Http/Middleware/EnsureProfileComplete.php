<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasCompletedProfile()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Silakan lengkapi profil terlebih dahulu.',
                ], 403);
            }

            return redirect()
                ->route('profile.complete.show')
                ->with('status', 'Lengkapi nomor WhatsApp, jenis kelamin, dan tanggal lahir sebelum masuk ke dashboard.');
        }

        return $next($request);
    }
}
