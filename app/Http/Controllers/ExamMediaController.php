<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Services\AttemptSnapshotService;
use App\Services\QuestionMediaService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExamMediaController extends Controller
{
    public function __construct(
        private readonly AttemptSnapshotService $snapshotService,
        private readonly QuestionMediaService $mediaService,
    ) {}

    public function show(Request $request, Attempt $attempt, int $position, string $slot): BinaryFileResponse
    {
        $user = $request->user();
        if (! $user || (int) $attempt->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki izin mengakses media ujian ini.');
        }

        // Gambar pembahasan tidak boleh diakses sebelum ujian selesai (atau sebelum jadwal Akbar selesai).
        if ($slot === 'explanation') {
            if (! $attempt->isFinished()) {
                abort(403, 'Media pembahasan hanya dapat dilihat setelah ujian selesai.');
            }

            $akbar = $attempt->package()->with('tryoutAkbar')->first()?->tryoutAkbar;
            if ($akbar !== null && ! $akbar->isResultsUnlocked()) {
                abort(403, 'Media pembahasan Try Out Akbar hanya dapat dilihat setelah jadwal selesai.');
            }
        }

        $path = $this->snapshotService->resolveMediaPathFromSnapshot($attempt, $position, $slot);
        if (! $path || ! $this->mediaService->exists($path)) {
            abort(404);
        }

        return response()->file($this->mediaService->fullPath($path), [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
