<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OperatorDashboardController extends Controller
{
    public function index(): View
    {
        return view('operator.dashboard', [
            'operator' => Auth::guard('operator')->user(),
        ]);
    }
}
