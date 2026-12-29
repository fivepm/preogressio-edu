<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activeEntitlements = $user->entitlements()
            ->with('package')
            ->active()
            ->latest('starts_at')
            ->get();

        return view('dashboard', [
            'user' => $user,
            'activeEntitlements' => $activeEntitlements,
        ]);
    }
}
