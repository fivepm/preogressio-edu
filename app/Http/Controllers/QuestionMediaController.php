<?php

namespace App\Http\Controllers;

use App\Models\Entitlement;
use App\Models\Operator;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\TryoutPackage;
use App\Services\QuestionMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuestionMediaController extends Controller
{
    public function __construct(
        private readonly QuestionMediaService $mediaService,
    ) {}

    public function show(Request $request, Question $question, string $slot): BinaryFileResponse
    {
        if (! $this->canAccess($request, $question)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses gambar soal ini.');
        }

        $path = $this->resolvePath($question, $slot);
        if (! $path || ! $this->mediaService->exists($path)) {
            abort(404);
        }

        return response()->file($this->mediaService->fullPath($path), [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function canAccess(Request $request, Question $question): bool
    {
        if ($request->session()->get('admin_authenticated') === true) {
            return true;
        }

        $operator = Auth::guard('operator')->user();
        if ($operator instanceof Operator && $operator->is_active) {
            return true;
        }

        $user = Auth::guard('web')->user();
        if (! $user) {
            return false;
        }

        $publishedPackageIds = $question->packages()
            ->where('tryout_packages.status', TryoutPackage::STATUS_PUBLISHED)
            ->pluck('tryout_packages.id');

        if ($publishedPackageIds->isEmpty()) {
            return false;
        }

        return Entitlement::query()
            ->where('user_id', $user->id)
            ->whereIn('package_id', $publishedPackageIds)
            ->active()
            ->exists();
    }

    private function resolvePath(Question $question, string $slot): ?string
    {
        if ($slot === 'body') {
            return $question->image;
        }

        if ($slot === 'explanation') {
            return $question->explanation_image;
        }

        if (str_starts_with($slot, 'option-')) {
            $label = strtoupper(substr($slot, 7));
            if (! in_array($label, QuestionOption::LABELS, true)) {
                return null;
            }

            return $question->options()
                ->where('label', $label)
                ->value('image');
        }

        return null;
    }
}
