<?php

namespace App\Http\Controllers;

use App\Models\DashboardBanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardBannerMediaController extends Controller
{
    public function show(Request $request, DashboardBanner $banner): BinaryFileResponse
    {
        if (! $banner->is_active && ! $request->session()->get('admin_authenticated', false)) {
            abort(404);
        }

        $path = $banner->image;
        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
