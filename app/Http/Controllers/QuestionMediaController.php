<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\AttemptMediaReference;
use App\Models\Entitlement;
use App\Models\Master;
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

    public function showInline(Request $request, string $filename): BinaryFileResponse
    {
        $path = QuestionMediaService::inlinePathForFilename($filename);

        if (! $this->canAccessInline($request, $path)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses gambar soal ini.');
        }

        if (! $this->mediaService->exists($path)) {
            abort(404);
        }

        return response()->file($this->mediaService->fullPath($path), [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(Request $request, Question $question, string $slot): BinaryFileResponse
    {
        if (! $this->canAccess($request, $question, $slot)) {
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

    private function canAccessInline(Request $request, string $path): bool
    {
        if ($request->session()->get('admin_authenticated') === true) {
            return true;
        }

        $operator = Auth::guard('operator')->user();
        if ($operator instanceof Operator && $operator->is_active) {
            return true;
        }

        $master = Auth::guard('master')->user();
        if ($master instanceof Master && $master->is_active) {
            return true;
        }

        $user = Auth::guard('web')->user();
        if (! $user) {
            return false;
        }

        $inlineUrl = QuestionMediaService::inlineUrlForPath($path);

        // Cek apakah gambar direferensikan oleh attempt milik peserta ini.
        $attemptIds = AttemptMediaReference::query()
            ->where('path', $path)
            ->pluck('attempt_id');

        if ($attemptIds->isNotEmpty()) {
            $userAttempts = Attempt::query()
                ->whereIn('id', $attemptIds)
                ->where('user_id', $user->id)
                ->get();

            foreach ($userAttempts as $attempt) {
                if ($attempt->isFinished()) {
                    return true;
                }

                // Saat ujian masih berlangsung, izinkan hanya jika gambar tampil di teks soal/opsi (bukan pembahasan/KEY MASTER).
                foreach ($attempt->snapshotQuestions() as $q) {
                    if (str_contains((string) ($q['body'] ?? ''), $inlineUrl)) {
                        return true;
                    }
                    foreach ($q['options'] ?? [] as $opt) {
                        if (str_contains((string) ($opt['body'] ?? ''), $inlineUrl)) {
                            return true;
                        }
                    }
                }
            }
        }

        // Cadangan untuk peserta ber-entitlement aktif (hanya untuk gambar pada teks soal/opsi paket terbit).
        $needle = '%'.$inlineUrl.'%';
        $questionIds = Question::query()
            ->where('body', 'like', $needle)
            ->pluck('id')
            ->merge(
                QuestionOption::query()
                    ->where('body', 'like', $needle)
                    ->pluck('question_id')
            )
            ->unique();

        if ($questionIds->isEmpty()) {
            return false;
        }

        $publishedPackageIds = TryoutPackage::query()
            ->where('status', TryoutPackage::STATUS_PUBLISHED)
            ->whereHas('questions', fn ($q) => $q->whereIn('questions.id', $questionIds))
            ->pluck('id');

        if ($publishedPackageIds->isEmpty()) {
            return false;
        }

        return Entitlement::query()
            ->where('user_id', $user->id)
            ->whereIn('package_id', $publishedPackageIds)
            ->active()
            ->exists();
    }

    private function canAccess(Request $request, Question $question, string $slot = 'body'): bool
    {
        if ($request->session()->get('admin_authenticated') === true) {
            return true;
        }

        $operator = Auth::guard('operator')->user();
        if ($operator instanceof Operator && $operator->is_active) {
            return true;
        }

        $master = Auth::guard('master')->user();
        if ($master instanceof Master && $master->is_active) {
            return true;
        }

        $user = Auth::guard('web')->user();
        if (! $user) {
            return false;
        }

        $publishedPackages = $question->packages()
            ->with('tryoutAkbar')
            ->where('tryout_packages.status', TryoutPackage::STATUS_PUBLISHED)
            ->get();

        if ($publishedPackages->isEmpty()) {
            return false;
        }

        if ($slot === 'explanation') {
            $publishedPackages = $publishedPackages->filter(
                fn (TryoutPackage $pkg): bool => $pkg->tryoutAkbar === null || $pkg->tryoutAkbar->isResultsUnlocked()
            );

            if ($publishedPackages->isEmpty()) {
                return false;
            }
        }

        return Entitlement::query()
            ->where('user_id', $user->id)
            ->whereIn('package_id', $publishedPackages->pluck('id'))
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
