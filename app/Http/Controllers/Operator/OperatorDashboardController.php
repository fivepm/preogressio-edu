<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\SubMaterial;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OperatorDashboardController extends Controller
{
    public function index(): View
    {
        $statusCounts = Question::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $readyBySubtest = Question::query()
            ->join('sub_materials', 'sub_materials.id', '=', 'questions.sub_material_id')
            ->where('questions.status', Question::STATUS_READY)
            ->selectRaw('sub_materials.subtest, COUNT(*) as total')
            ->groupBy('sub_materials.subtest')
            ->pluck('total', 'subtest');

        return view('operator.dashboard', [
            'operator' => Auth::guard('operator')->user(),
            'stats' => [
                'total' => (int) $statusCounts->sum(),
                'ready' => (int) ($statusCounts[Question::STATUS_READY] ?? 0),
                'draft' => (int) ($statusCounts[Question::STATUS_DRAFT] ?? 0),
                'archived' => (int) ($statusCounts[Question::STATUS_ARCHIVED] ?? 0),
                'ready_twk' => (int) ($readyBySubtest[SubMaterial::SUBTEST_TWK] ?? 0),
                'ready_tiu' => (int) ($readyBySubtest[SubMaterial::SUBTEST_TIU] ?? 0),
                'ready_tkp' => (int) ($readyBySubtest[SubMaterial::SUBTEST_TKP] ?? 0),
            ],
        ]);
    }
}
