<?php

namespace App\Http\Controllers;

use App\Models\TryoutPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PackageThumbnailController extends Controller
{
    public function show(Request $request, TryoutPackage $package): BinaryFileResponse
    {
        if (! $package->isPublished() && ! $request->session()->get('admin_authenticated', false)) {
            abort(404);
        }

        $path = $package->thumbnail;
        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
