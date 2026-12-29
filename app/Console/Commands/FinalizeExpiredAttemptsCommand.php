<?php

namespace App\Console\Commands;

use App\Models\Attempt;
use App\Services\ExamScoringService;
use Illuminate\Console\Command;

class FinalizeExpiredAttemptsCommand extends Command
{
    protected $signature = 'attempts:finalize-expired';

    protected $description = 'Menutup dan menilai otomatis pengerjaan ujian yang sudah melewati batas waktu server.';

    public function handle(ExamScoringService $scoringService): int
    {
        $graceSeconds = (int) config('progressio.exam.deadline_grace_seconds', 5);
        $cutoff = now()->subSeconds($graceSeconds);

        $expiredAttempts = Attempt::query()
            ->inProgress()
            ->where('deadline_at', '<=', $cutoff)
            ->orderBy('id')
            ->get();

        $closedCount = 0;

        foreach ($expiredAttempts as $attempt) {
            $finished = $scoringService->finalize($attempt);
            if ($finished->isFinished()) {
                $closedCount++;
            }
        }

        $this->info("Selesai: {$closedCount} pengerjaan ujian kedaluwarsa berhasil ditutup dan dinilai.");

        return self::SUCCESS;
    }
}
