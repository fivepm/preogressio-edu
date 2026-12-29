<?php

namespace Tests\Feature\Report;

use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Models\Question;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Services\ExamAttemptService;
use App\Services\ExamScoringService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Exam\Concerns\CreatesFullPackage;
use Tests\TestCase;

class ReportServiceTest extends TestCase
{
    use CreatesFullPackage;
    use RefreshDatabase;

    public function test_report_calculates_scores_sub_materials_and_timing_from_snapshot_not_live_question_bank(): void
    {
        $package = $this->createReadyPublishedPackage([
            'passing_twk' => 65,
            'passing_tiu' => 80,
            'passing_tkp' => 166,
        ]);
        $user = $this->createVerifiedParticipant();
        $this->grantActiveEntitlement($user, $package);

        $attemptService = app(ExamAttemptService::class);
        $scoringService = app(ExamScoringService::class);
        $reportService = app(ReportService::class);

        $attempt = $attemptService->startOrResume($user, $package);
        $snapshotQuestions = $attempt->snapshotQuestions();

        // Set deterministic answers and seconds_spent:
        // TWK (1..30): first 20 correct (100 pts), next 5 wrong (0), last 5 empty (0)
        // TIU (31..65): first 15 correct (75 pts, below 80!), next 15 wrong (0), last 5 empty (0)
        // TKP (66..110): first 40 pick point-5 option (200 pts), next 3 pick point-2 option (6 pts), last 2 empty (0) -> 206 pts
        $expectedTotalActiveSeconds = 0;
        foreach ($snapshotQuestions as $idx => $q) {
            $pos = (int) $q['position'];
            $subtest = (string) $q['subtest'];
            $option = null;
            $seconds = 30;

            if ($subtest === SubMaterial::SUBTEST_TWK) {
                $local = $pos; // 1..30
                if ($local <= 20) {
                    $option = $q['correct_option'];
                } elseif ($local <= 25) {
                    $option = $q['correct_option'] === 'A' ? 'B' : 'A';
                }
                $seconds = match ($pos) {
                    1 => 150,
                    2 => 120,
                    default => 40,
                };
            } elseif ($subtest === SubMaterial::SUBTEST_TIU) {
                $local = $pos - 30; // 1..35
                if ($local <= 15) {
                    $option = $q['correct_option'];
                } elseif ($local <= 30) {
                    $option = $q['correct_option'] === 'A' ? 'B' : 'A';
                }
                $seconds = match ($pos) {
                    31 => 140,
                    32 => 110,
                    33 => 95,
                    default => 50,
                };
            } else {
                $local = $pos - 65; // 1..45
                if ($local <= 40) {
                    $best = collect($q['options'])->firstWhere('tkp_point', 5);
                    $option = $best['label'];
                } elseif ($local <= 43) {
                    $low = collect($q['options'])->firstWhere('tkp_point', 2);
                    $option = $low['label'];
                }
                $seconds = $pos === 66 ? 130 : 35;
            }

            $expectedTotalActiveSeconds += $seconds;

            AttemptAnswer::query()
                ->where('attempt_id', $attempt->id)
                ->where('question_id', $q['question_id'])
                ->update([
                    'option' => $option,
                    'is_doubt' => $pos === 10,
                    'seconds_spent' => $seconds,
                ]);
        }

        // Hindari tambahan elapsed pada saat finalize dengan menyelaraskan last_activity_at = now
        $now = now();
        $attempt->forceFill(['last_activity_at' => $now])->save();
        $finished = $scoringService->finalize($attempt, $now);

        // Ubah bank soal terkini (ganti sub materi & ubah opsi) — report HARUS tetap memakai snapshot!
        $firstSubMat = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TWK)->firstOrFail();
        $firstSubMat->update(['name' => 'Nama Sub Materi Baru Diubah']);
        Question::query()->where('id', $snapshotQuestions[0]['question_id'])->update([
            'body' => '<p>Diubah setelah ujian</p>',
        ]);
        $package->update([
            'passing_twk' => 140,
            'passing_tiu' => 170,
        ]);

        $report = $reportService->buildForAttempt($finished->fresh());

        // Cek skor & ambang batas dari snapshot
        $this->assertSame(100, $report['subtests']['twk']['score']);
        $this->assertSame(65, $report['subtests']['twk']['passing']);
        $this->assertSame(35, $report['subtests']['twk']['delta']);
        $this->assertTrue($report['subtests']['twk']['passed']);

        $this->assertSame(75, $report['subtests']['tiu']['score']);
        $this->assertSame(80, $report['subtests']['tiu']['passing']);
        $this->assertSame(-5, $report['subtests']['tiu']['delta']);
        $this->assertFalse($report['subtests']['tiu']['passed']);

        $this->assertSame(206, $report['subtests']['tkp']['score']);
        $this->assertSame(166, $report['subtests']['tkp']['passing']);
        $this->assertSame(40, $report['subtests']['tkp']['delta']);
        $this->assertTrue($report['subtests']['tkp']['passed']);

        $this->assertSame(381, $report['summary']['score_total']);
        $this->assertFalse($report['summary']['passed']);
        $this->assertSame(98, $report['summary']['answered']);
        $this->assertSame(12, $report['summary']['empty']);
        $this->assertSame(1, $report['summary']['doubt']);

        // Cek sub materi TWK tetap memakai nama snapshot (bukan 'Nama Sub Materi Baru Diubah')
        $twkNames = collect($report['sub_materials']['twk'])->pluck('name')->all();
        $this->assertNotContains('Nama Sub Materi Baru Diubah', $twkNames);

        // Cek TKP memakai rata-rata poin (avg_point), bukan accuracy
        foreach ($report['sub_materials']['tkp'] as $tkpMat) {
            $this->assertNull($tkpMat['accuracy']);
            $this->assertIsFloat($tkpMat['avg_point']);
        }
        // Cek TWK/TIU memakai accuracy, bukan avg_point
        foreach ($report['sub_materials']['twk'] as $twkMat) {
            $this->assertIsFloat($twkMat['accuracy']);
            $this->assertNull($twkMat['avg_point']);
        }

        // Cek statistik waktu
        $this->assertSame($expectedTotalActiveSeconds, $report['timing']['total_active_seconds']);
        $this->assertSame(round($expectedTotalActiveSeconds / 110, 1), $report['timing']['avg_seconds_per_question']);
        $this->assertSame(6, $report['timing']['slow_question_count']); // pos 1(150), 31(140), 66(130), 2(120), 32(110), 33(95)

        // Top 5 soal terlama: 1 (150s), 31 (140s), 66 (130s), 2 (120s), 32 (110s)
        $slowestPositions = collect($report['timing']['slowest_questions'])->pluck('position')->all();
        $this->assertSame([1, 31, 66, 2, 32], $slowestPositions);
    }

    public function test_report_falls_back_to_sub_material_table_when_legacy_snapshot_omits_name(): void
    {
        $package = $this->createReadyPublishedPackage();
        $user = $this->createVerifiedParticipant();
        $this->grantActiveEntitlement($user, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);
        $finished = app(ExamScoringService::class)->finalize($attempt);

        // Simulasikan snapshot lama yang belum menyimpan sub_material_name
        $snapshot = $finished->snapshot;
        $firstSubMaterialId = (int) $snapshot['questions'][0]['sub_material_id'];
        $expectedDbName = (string) SubMaterial::query()->findOrFail($firstSubMaterialId)->name;
        unset($snapshot['questions'][0]['sub_material_name']);
        $finished->forceFill(['snapshot' => $snapshot])->save();

        $report = app(ReportService::class)->buildForAttempt($finished->fresh());
        $this->assertSame($expectedDbName, $report['timing']['per_question'][0]['sub_material_name']);
    }

    public function test_peer_average_requires_minimum_10_first_attempts_ignores_repeats_and_caches_result(): void
    {
        Cache::flush();

        $package = $this->createReadyPublishedPackage();
        $reportService = app(ReportService::class);
        $attemptService = app(ExamAttemptService::class);
        $scoringService = app(ExamScoringService::class);

        // Buat 9 peserta selesai (belum mencapai 10)
        for ($i = 1; $i <= 9; $i++) {
            $u = $this->createVerifiedParticipant();
            $this->grantActiveEntitlement($u, $package);
            $att = $attemptService->startOrResume($u, $package);
            $finished = $scoringService->finalize($att);
            $finished->forceFill([
                'score_twk' => 100,
                'score_tiu' => 100,
                'score_tkp' => 180,
                'score_total' => 380,
            ])->save();

            // Tambah pengulangan #2 dengan skor sangat tinggi — tidak boleh ikut dihitung!
            $att2 = $attemptService->startOrResume($u, $package);
            $finished2 = $scoringService->finalize($att2);
            $finished2->forceFill([
                'score_twk' => 150,
                'score_tiu' => 175,
                'score_tkp' => 225,
                'score_total' => 550,
            ])->save();
        }

        $avg9 = $reportService->peerAverageForPackage($package->id);
        $this->assertFalse($avg9['available']);
        $this->assertSame(9, $avg9['participant_count']);
        $this->assertNull($avg9['score_total']);
        $this->assertTrue(Cache::has(ReportService::peerAverageCacheKey($package->id)));

        // Peserta ke-10 selesai -> cache ter-invalidate dan rata-rata tampil
        $u10 = $this->createVerifiedParticipant();
        $this->grantActiveEntitlement($u10, $package);
        $att10 = $attemptService->startOrResume($u10, $package);
        $finished10 = $scoringService->finalize($att10);
        $finished10->forceFill([
            'score_twk' => 110,
            'score_tiu' => 120,
            'score_tkp' => 190,
            'score_total' => 420,
        ])->save();

        // Hapus cache agar query agregat membaca skor yang baru di-update manual di test
        ReportService::forgetPeerAverageCache($package->id);

        $avg10 = $reportService->peerAverageForPackage($package->id);
        $this->assertTrue($avg10['available']);
        $this->assertSame(10, $avg10['participant_count']);
        $this->assertSame(101.0, $avg10['score_twk']); // (9*100 + 110)/10
        $this->assertSame(102.0, $avg10['score_tiu']); // (9*100 + 120)/10
        $this->assertSame(181.0, $avg10['score_tkp']); // (9*180 + 190)/10
        $this->assertSame(384.0, $avg10['score_total']); // (9*380 + 420)/10
    }

    public function test_score_trend_separates_cpns_and_kedinasan_and_uses_only_first_attempts(): void
    {
        $cpns1 = $this->createReadyPublishedPackage(['name' => 'CPNS Paket 1', 'type' => TryoutPackage::TYPE_CPNS]);
        $cpns2 = $this->createReadyPublishedPackage(['name' => 'CPNS Paket 2', 'type' => TryoutPackage::TYPE_CPNS]);
        $kedinasan1 = $this->createReadyPublishedPackage(['name' => 'Kedinasan Paket 1', 'type' => TryoutPackage::TYPE_KEDINASAN]);

        $user = $this->createVerifiedParticipant();
        $attemptService = app(ExamAttemptService::class);
        $scoringService = app(ExamScoringService::class);

        foreach ([$cpns1, $cpns2, $kedinasan1] as $pkg) {
            $this->grantActiveEntitlement($user, $pkg);
        }

        $a1 = $scoringService->finalize($attemptService->startOrResume($user, $cpns1), now()->subDays(3));
        $a1->forceFill(['score_total' => 350, 'finished_at' => now()->subDays(3)])->save();

        // Pengulangan CPNS Paket 1 (#2) tidak boleh muncul di tren
        $a1Repeat = $scoringService->finalize($attemptService->startOrResume($user, $cpns1), now()->subDays(2));
        $a1Repeat->forceFill(['score_total' => 500, 'finished_at' => now()->subDays(2)])->save();

        $a2 = $scoringService->finalize($attemptService->startOrResume($user, $cpns2), now()->subDay());
        $a2->forceFill(['score_total' => 410, 'finished_at' => now()->subDay()])->save();

        $k1 = $scoringService->finalize($attemptService->startOrResume($user, $kedinasan1), now());
        $k1->forceFill(['score_total' => 395, 'finished_at' => now()])->save();

        $trend = app(ReportService::class)->buildScoreTrend($user);

        $this->assertCount(2, $trend['cpns']);
        $this->assertSame(['CPNS Paket 1', 'CPNS Paket 2'], collect($trend['cpns'])->pluck('package_name')->all());
        $this->assertSame([350, 410], collect($trend['cpns'])->pluck('score_total')->all());

        $this->assertCount(1, $trend['kedinasan']);
        $this->assertSame(['Kedinasan Paket 1'], collect($trend['kedinasan'])->pluck('package_name')->all());
        $this->assertSame([395], collect($trend['kedinasan'])->pluck('score_total')->all());
    }
}
