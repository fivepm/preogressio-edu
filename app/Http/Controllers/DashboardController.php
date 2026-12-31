<?php

namespace App\Http\Controllers;

use App\Models\DashboardBanner;
use App\Models\TryoutPackage;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $activePackageIds = $user->entitlements()
            ->active()
            ->pluck('package_id')
            ->all();

        $banners = DashboardBanner::query()
            ->active()
            ->ordered()
            ->get();

        $recommendedPackages = TryoutPackage::query()
            ->openForSale()
            ->when($activePackageIds !== [], fn ($q) => $q->whereNotIn('id', $activePackageIds))
            ->orderByDesc('discount_amount')
            ->orderBy('price')
            ->orderBy('name')
            ->limit(8)
            ->get();

        return view('dashboard', [
            'user' => $user,
            'banners' => $banners,
            'recommendedPackages' => $recommendedPackages,
            'hasOwnedPackages' => $activePackageIds !== [],
        ]);
    }
}
