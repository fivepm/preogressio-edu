<?php

namespace App\Http\Controllers;

use App\Models\TryoutAkbar;
use App\Models\TryoutPackage;
use App\Services\LeaderboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function __construct(
        private readonly LeaderboardService $leaderboardService,
    ) {}

    public function package(Request $request, TryoutPackage $package): View|RedirectResponse
    {
        $user = $request->user();

        if ($package->isAkbarOnly()) {
            $akbar = $package->tryoutAkbar()->first();
            if ($akbar !== null) {
                return redirect()->route('leaderboard.akbar', $akbar);
            }
        }

        if (! $user->hasActiveEntitlement($package)) {
            abort(403, 'Kamu harus memiliki akses aktif ke paket ini untuk membuka leaderboard.');
        }

        $data = $this->leaderboardService->forPackage(
            package: $package,
            viewer: $user,
            page: (int) $request->query('page', 1),
            perPage: 25,
            path: route('leaderboard.package', $package),
        );

        return view('leaderboard.show', [
            'title' => "Leaderboard {$package->name}",
            'subtitle' => 'Peringkat berdasarkan pengerjaan pertama yang selesai (urut: Total, TKP, TIU, TWK, lalu durasi tercepat).',
            'backUrl' => route('packages.show', $package),
            'backLabel' => 'Kembali ke Detail Paket',
            'activeNav' => 'my-packages',
            'isAkbar' => false,
            'data' => $data,
        ]);
    }

    public function akbar(Request $request, TryoutAkbar $akbar): View
    {
        $user = $request->user();

        if (! $user->hasActiveAkbarEntitlement($akbar)) {
            abort(403, 'Kamu harus terdaftar pada Try Out Akbar ini untuk membuka leaderboard.');
        }

        $data = $this->leaderboardService->forAkbar(
            akbar: $akbar,
            viewer: $user,
            page: (int) $request->query('page', 1),
            perPage: 25,
            path: route('leaderboard.akbar', $akbar),
        );

        return view('leaderboard.show', [
            'title' => "Leaderboard {$akbar->name}",
            'subtitle' => $data['is_provisional']
                ? 'Leaderboard sementara diperbarui berkala setiap 60 detik selama jadwal berlangsung. Peringkat akhir ditetapkan setelah jadwal selesai dan seluruh pengerjaan dinilai.'
                : 'Leaderboard akhir resmi setelah jadwal selesai dan seluruh pengerjaan selesai dinilai.',
            'backUrl' => route('akbar.show', $akbar),
            'backLabel' => 'Kembali ke Try Out Akbar',
            'activeNav' => 'akbar',
            'isAkbar' => true,
            'data' => $data,
        ]);
    }
}
