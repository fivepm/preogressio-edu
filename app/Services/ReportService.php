<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const MAX_SCORES = [
        SubMaterial::SUBTEST_TWK => 150,
        SubMaterial::SUBTEST_TIU => 175,
        SubMaterial::SUBTEST_TKP => 225,
    ];

    public const SUBTEST_NAMES = [
        SubMaterial::SUBTEST_TWK => 'Tes Wawasan Kebangsaan',
        SubMaterial::SUBTEST_TIU => 'Tes Intelegensi Umum',
        SubMaterial::SUBTEST_TKP => 'Tes Karakteristik Pribadi',
    ];

    public function __construct(
        private readonly ReportRecommendationService $recommendationService,
    ) {}

    public static function peerAverageCacheKey(int $packageId): string
    {
        return "report:peer_average:package:{$packageId}";
    }

    public static function forgetPeerAverageCache(int $packageId): void
    {
        Cache::forget(self::peerAverageCacheKey($packageId));
    }

    /**
     * Mencari pengerjaan pertama (number = 1) yang sudah selesai untuk peserta dan paket.
     */
    public function findFirstFinishedAttempt(User $user, TryoutPackage $package): ?Attempt
    {
        return Attempt::query()
            ->where('user_id', $user->id)
            ->where('package_id', $package->id)
            ->where('number', 1)
            ->finished()
            ->first();
    }

    /**
     * Menghitung seluruh data report dari snapshot dan attempt_answers (bukan dari bank soal terkini).
     *
     * @return array<string, mixed>
     */
    public function buildForAttempt(Attempt $attempt): array
    {
        $attempt->loadMissing('package');

        $pkgSnapshot = $attempt->snapshotPackage();
        $questions = $attempt->snapshotQuestions();
        $answersByQuestionId = $attempt->answers()->get()->keyBy('question_id');

        $targetSeconds = (int) config('progressio.report.target_seconds_per_question', 54);
        $slowThresholdSeconds = (int) config('progressio.report.slow_question_seconds', 90);

        $fallbackSubMaterialNames = $this->resolveFallbackSubMaterialNames($questions);

        $subtests = [
            SubMaterial::SUBTEST_TWK => $this->emptySubtestBucket(
                SubMaterial::SUBTEST_TWK,
                (int) ($pkgSnapshot['passing_twk'] ?? 65)
            ),
            SubMaterial::SUBTEST_TIU => $this->emptySubtestBucket(
                SubMaterial::SUBTEST_TIU,
                (int) ($pkgSnapshot['passing_tiu'] ?? 80)
            ),
            SubMaterial::SUBTEST_TKP => $this->emptySubtestBucket(
                SubMaterial::SUBTEST_TKP,
                (int) ($pkgSnapshot['passing_tkp'] ?? 166)
            ),
        ];

        $subMaterialsBySubtest = [
            SubMaterial::SUBTEST_TWK => [],
            SubMaterial::SUBTEST_TIU => [],
            SubMaterial::SUBTEST_TKP => [],
        ];

        $perQuestion = [];
        $totalActiveSeconds = 0;
        $totalAnswered = 0;
        $totalEmpty = 0;
        $totalDoubt = 0;
        $slowQuestionCount = 0;

        foreach ($questions as $question) {
            $position = (int) ($question['position'] ?? 0);
            $questionId = (int) ($question['question_id'] ?? 0);
            $subtest = (string) ($question['subtest'] ?? '');

            if (! isset($subtests[$subtest])) {
                continue;
            }

            $subMaterialId = (int) ($question['sub_material_id'] ?? 0);
            $snapshotSubMaterialName = trim((string) ($question['sub_material_name'] ?? ''));
            $subMaterialName = $snapshotSubMaterialName !== ''
                ? $snapshotSubMaterialName
                : ($fallbackSubMaterialNames[$subMaterialId] ?? 'Sub Materi Lainnya');

            $answer = $answersByQuestionId->get($questionId);
            $selected = $answer?->option ? strtoupper((string) $answer->option) : null;
            $isEmpty = $selected === null;
            $isDoubt = (bool) ($answer?->is_doubt ?? false);
            $secondsSpent = max(0, (int) ($answer?->seconds_spent ?? 0));
            $isSlow = $secondsSpent > $slowThresholdSeconds;

            $totalActiveSeconds += $secondsSpent;
            if ($isEmpty) {
                $totalEmpty++;
            } else {
                $totalAnswered++;
            }
            if ($isDoubt) {
                $totalDoubt++;
            }
            if ($isSlow) {
                $slowQuestionCount++;
            }

            $isTkp = $subtest === SubMaterial::SUBTEST_TKP;
            $earnedPoint = 0;
            $isCorrect = false;
            $isWrong = false;

            if (! $isEmpty) {
                if ($isTkp) {
                    foreach ($question['options'] ?? [] as $opt) {
                        if (strtoupper((string) ($opt['label'] ?? '')) === $selected) {
                            $earnedPoint = max(0, min(5, (int) ($opt['tkp_point'] ?? 0)));
                            break;
                        }
                    }
                    $isCorrect = $earnedPoint === 5;
                    $isWrong = $earnedPoint < 5;
                } else {
                    $correctOption = isset($question['correct_option'])
                        ? strtoupper((string) $question['correct_option'])
                        : null;
                    if ($correctOption !== null && $selected === $correctOption) {
                        $earnedPoint = 5;
                        $isCorrect = true;
                    } else {
                        $isWrong = true;
                    }
                }
            }

            // Akumulasi subtes
            $subtests[$subtest]['total_questions']++;
            $subtests[$subtest]['total_seconds'] += $secondsSpent;
            $subtests[$subtest]['score'] += $earnedPoint;
            if ($isEmpty) {
                $subtests[$subtest]['empty']++;
            } else {
                $subtests[$subtest]['answered']++;
                if ($isCorrect) {
                    $subtests[$subtest]['correct']++;
                } else {
                    $subtests[$subtest]['wrong']++;
                }
            }
            if ($isSlow) {
                $subtests[$subtest]['slow_count']++;
            }

            // Akumulasi sub materi
            $subMaterialKey = $subMaterialId > 0 ? "id:{$subMaterialId}" : 'name:'.mb_strtolower($subMaterialName);
            if (! isset($subMaterialsBySubtest[$subtest][$subMaterialKey])) {
                $subMaterialsBySubtest[$subtest][$subMaterialKey] = [
                    'subtest' => $subtest,
                    'subtest_label' => SubMaterial::labelForSubtest($subtest),
                    'sub_material_id' => $subMaterialId,
                    'name' => $subMaterialName,
                    'is_tkp' => $isTkp,
                    'total_questions' => 0,
                    'answered' => 0,
                    'correct' => 0,
                    'wrong' => 0,
                    'empty' => 0,
                    'optimal_count' => 0,
                    'points_sum' => 0,
                    'total_seconds' => 0,
                    'accuracy' => null,
                    'avg_point' => null,
                    'avg_seconds' => 0.0,
                ];
            }

            $bucket = &$subMaterialsBySubtest[$subtest][$subMaterialKey];
            $bucket['total_questions']++;
            $bucket['total_seconds'] += $secondsSpent;
            $bucket['points_sum'] += $earnedPoint;
            if ($isEmpty) {
                $bucket['empty']++;
            } else {
                $bucket['answered']++;
                if ($isTkp) {
                    if ($earnedPoint === 5) {
                        $bucket['optimal_count']++;
                    }
                } elseif ($isCorrect) {
                    $bucket['correct']++;
                } else {
                    $bucket['wrong']++;
                }
            }
            unset($bucket);

            $perQuestion[] = [
                'position' => $position,
                'question_id' => $questionId,
                'subtest' => $subtest,
                'subtest_label' => SubMaterial::labelForSubtest($subtest),
                'sub_material_id' => $subMaterialId,
                'sub_material_name' => $subMaterialName,
                'option' => $selected,
                'is_tkp' => $isTkp,
                'is_empty' => $isEmpty,
                'is_doubt' => $isDoubt,
                'is_correct' => $isCorrect,
                'is_wrong' => $isWrong,
                'earned_point' => $earnedPoint,
                'seconds_spent' => $secondsSpent,
                'is_slow' => $isSlow,
                'has_key_master' => filled($question['key_master'] ?? null),
            ];
        }

        // Finalisasi agregat subtes
        foreach ($subtests as $subKey => &$sub) {
            $sub['delta'] = $sub['score'] - $sub['passing'];
            $sub['passed'] = $sub['score'] >= $sub['passing'];
            $sub['avg_seconds'] = $sub['total_questions'] > 0
                ? round($sub['total_seconds'] / $sub['total_questions'], 1)
                : 0.0;
            $sub['accuracy'] = (! $sub['is_tkp'] && $sub['total_questions'] > 0)
                ? round(($sub['correct'] / $sub['total_questions']) * 100, 1)
                : null;
            $sub['avg_point'] = ($sub['is_tkp'] && $sub['total_questions'] > 0)
                ? round($sub['score'] / $sub['total_questions'], 2)
                : null;
        }
        unset($sub);

        // Finalisasi agregat sub materi
        foreach ($subMaterialsBySubtest as $subKey => &$materials) {
            foreach ($materials as &$mat) {
                $mat['avg_seconds'] = $mat['total_questions'] > 0
                    ? round($mat['total_seconds'] / $mat['total_questions'], 1)
                    : 0.0;
                if ($mat['is_tkp']) {
                    $mat['avg_point'] = $mat['total_questions'] > 0
                        ? round($mat['points_sum'] / $mat['total_questions'], 2)
                        : 0.0;
                    $mat['accuracy'] = null;
                } else {
                    $mat['accuracy'] = $mat['total_questions'] > 0
                        ? round(($mat['correct'] / $mat['total_questions']) * 100, 1)
                        : 0.0;
                    $mat['avg_point'] = null;
                }
            }
            unset($mat);

            $materials = array_values($materials);
        }
        unset($materials);

        $totalQuestions = count($perQuestion);
        $scoreTotal = $subtests[SubMaterial::SUBTEST_TWK]['score']
            + $subtests[SubMaterial::SUBTEST_TIU]['score']
            + $subtests[SubMaterial::SUBTEST_TKP]['score'];
        $passed = $subtests[SubMaterial::SUBTEST_TWK]['passed']
            && $subtests[SubMaterial::SUBTEST_TIU]['passed']
            && $subtests[SubMaterial::SUBTEST_TKP]['passed'];

        $elapsedSeconds = ($attempt->started_at && $attempt->finished_at)
            ? max(0, (int) $attempt->started_at->diffInSeconds($attempt->finished_at))
            : $totalActiveSeconds;

        $avgSecondsPerQuestion = $totalQuestions > 0
            ? round($totalActiveSeconds / $totalQuestions, 1)
            : 0.0;

        $slowestCandidates = array_values(array_filter(
            $perQuestion,
            static fn (array $item): bool => $item['seconds_spent'] > 0
        ));
        usort($slowestCandidates, static function (array $a, array $b): int {
            $cmp = $b['seconds_spent'] <=> $a['seconds_spent'];

            return $cmp !== 0 ? $cmp : ($a['position'] <=> $b['position']);
        });
        $slowestQuestions = array_slice($slowestCandidates, 0, 5);

        $peerAverage = $this->peerAverageForPackage((int) $attempt->package_id);

        $reportData = [
            'attempt' => $attempt,
            'package' => [
                'id' => (int) ($pkgSnapshot['id'] ?? $attempt->package_id),
                'name' => (string) ($pkgSnapshot['name'] ?? $attempt->package?->name ?? 'Try Out SKD'),
                'slug' => (string) ($pkgSnapshot['slug'] ?? $attempt->package?->slug ?? ''),
                'type' => (string) ($pkgSnapshot['type'] ?? $attempt->package?->type ?? TryoutPackage::TYPE_CPNS),
                'duration_minutes' => (int) ($pkgSnapshot['duration_minutes'] ?? config('progressio.exam.duration_minutes', 100)),
            ],
            'summary' => [
                'score_total' => $scoreTotal,
                'max_total' => 550,
                'passed' => $passed,
                'total_questions' => $totalQuestions,
                'answered' => $totalAnswered,
                'empty' => $totalEmpty,
                'doubt' => $totalDoubt,
                'total_active_seconds' => $totalActiveSeconds,
                'elapsed_seconds' => $elapsedSeconds,
                'avg_seconds_per_question' => $avgSecondsPerQuestion,
                'target_seconds_per_question' => $targetSeconds,
                'slow_threshold_seconds' => $slowThresholdSeconds,
                'slow_question_count' => $slowQuestionCount,
            ],
            'subtests' => $subtests,
            'sub_materials' => $subMaterialsBySubtest,
            'timing' => [
                'total_active_seconds' => $totalActiveSeconds,
                'elapsed_seconds' => $elapsedSeconds,
                'avg_seconds_per_question' => $avgSecondsPerQuestion,
                'target_seconds_per_question' => $targetSeconds,
                'slow_threshold_seconds' => $slowThresholdSeconds,
                'slow_question_count' => $slowQuestionCount,
                'per_subtest' => [
                    SubMaterial::SUBTEST_TWK => [
                        'label' => 'TWK',
                        'total_seconds' => $subtests[SubMaterial::SUBTEST_TWK]['total_seconds'],
                        'avg_seconds' => $subtests[SubMaterial::SUBTEST_TWK]['avg_seconds'],
                        'slow_count' => $subtests[SubMaterial::SUBTEST_TWK]['slow_count'],
                    ],
                    SubMaterial::SUBTEST_TIU => [
                        'label' => 'TIU',
                        'total_seconds' => $subtests[SubMaterial::SUBTEST_TIU]['total_seconds'],
                        'avg_seconds' => $subtests[SubMaterial::SUBTEST_TIU]['avg_seconds'],
                        'slow_count' => $subtests[SubMaterial::SUBTEST_TIU]['slow_count'],
                    ],
                    SubMaterial::SUBTEST_TKP => [
                        'label' => 'TKP',
                        'total_seconds' => $subtests[SubMaterial::SUBTEST_TKP]['total_seconds'],
                        'avg_seconds' => $subtests[SubMaterial::SUBTEST_TKP]['avg_seconds'],
                        'slow_count' => $subtests[SubMaterial::SUBTEST_TKP]['slow_count'],
                    ],
                ],
                'per_question' => $perQuestion,
                'slowest_questions' => $slowestQuestions,
            ],
            'peer_average' => $peerAverage,
        ];

        $reportData['recommendations'] = $this->recommendationService->generate($reportData);

        return $reportData;
    }

    /**
     * Menghitung rata-rata skor peserta dari pengerjaan pertama yang selesai
     * menggunakan query agregat dan di-cache lewat facade Cache bawaan Laravel.
     *
     * @return array{
     *     available: bool,
     *     min_participants: int,
     *     participant_count: int,
     *     score_twk: float|null,
     *     score_tiu: float|null,
     *     score_tkp: float|null,
     *     score_total: float|null
     * }
     */
    public function peerAverageForPackage(int $packageId): array
    {
        $minParticipants = (int) config('progressio.report.min_participants_for_average', 10);
        $ttl = (int) config('progressio.report.peer_average_cache_seconds', 600);

        return Cache::remember(self::peerAverageCacheKey($packageId), $ttl, function () use ($packageId, $minParticipants): array {
            $row = DB::table('attempts')
                ->where('package_id', $packageId)
                ->where('number', 1)
                ->where('status', Attempt::STATUS_FINISHED)
                ->selectRaw('COUNT(*) as participant_count, AVG(score_twk) as avg_twk, AVG(score_tiu) as avg_tiu, AVG(score_tkp) as avg_tkp, AVG(score_total) as avg_total')
                ->first();

            $count = (int) ($row?->participant_count ?? 0);
            $available = $count >= $minParticipants;

            return [
                'available' => $available,
                'min_participants' => $minParticipants,
                'participant_count' => $count,
                'score_twk' => $available && $row?->avg_twk !== null ? round((float) $row->avg_twk, 1) : null,
                'score_tiu' => $available && $row?->avg_tiu !== null ? round((float) $row->avg_tiu, 1) : null,
                'score_tkp' => $available && $row?->avg_tkp !== null ? round((float) $row->avg_tkp, 1) : null,
                'score_total' => $available && $row?->avg_total !== null ? round((float) $row->avg_total, 1) : null,
            ];
        });
    }

    /**
     * Tren skor dari pengerjaan pertama (number = 1) tiap paket yang selesai,
     * dipisahkan berdasarkan jenis paket (CPNS dan Sekolah Kedinasan).
     *
     * @return array{
     *     cpns: list<array<string, mixed>>,
     *     kedinasan: list<array<string, mixed>>
     * }
     */
    public function buildScoreTrend(User $user): array
    {
        $attempts = Attempt::query()
            ->with('package:id,name,slug,type')
            ->where('user_id', $user->id)
            ->where('number', 1)
            ->finished()
            ->orderBy('finished_at')
            ->orderBy('id')
            ->get();

        $trend = [
            TryoutPackage::TYPE_CPNS => [],
            TryoutPackage::TYPE_KEDINASAN => [],
        ];

        $tz = (string) config('progressio.display_timezone', 'Asia/Jakarta');

        foreach ($attempts as $attempt) {
            $pkgSnapshot = $attempt->snapshotPackage();
            $type = (string) ($pkgSnapshot['type'] ?? $attempt->package?->type ?? TryoutPackage::TYPE_CPNS);
            if (! isset($trend[$type])) {
                $type = TryoutPackage::TYPE_CPNS;
            }

            $trend[$type][] = [
                'attempt_id' => $attempt->id,
                'package_id' => $attempt->package_id,
                'package_name' => (string) ($pkgSnapshot['name'] ?? $attempt->package?->name ?? 'Try Out SKD'),
                'package_slug' => (string) ($pkgSnapshot['slug'] ?? $attempt->package?->slug ?? ''),
                'finished_at' => $attempt->finished_at?->copy()->timezone($tz)->toIso8601String(),
                'finished_label' => $attempt->finished_at?->copy()->timezone($tz)->translatedFormat('d M Y') ?? '-',
                'score_twk' => (int) $attempt->score_twk,
                'score_tiu' => (int) $attempt->score_tiu,
                'score_tkp' => (int) $attempt->score_tkp,
                'score_total' => (int) $attempt->score_total,
                'passed' => (bool) $attempt->passed,
            ];
        }

        return $trend;
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySubtestBucket(string $subtest, int $passing): array
    {
        return [
            'key' => $subtest,
            'label' => SubMaterial::labelForSubtest($subtest),
            'name' => self::SUBTEST_NAMES[$subtest] ?? strtoupper($subtest),
            'is_tkp' => $subtest === SubMaterial::SUBTEST_TKP,
            'score' => 0,
            'passing' => $passing,
            'delta' => -$passing,
            'passed' => false,
            'max' => self::MAX_SCORES[$subtest] ?? 150,
            'total_questions' => 0,
            'answered' => 0,
            'correct' => 0,
            'wrong' => 0,
            'empty' => 0,
            'total_seconds' => 0,
            'avg_seconds' => 0.0,
            'slow_count' => 0,
            'accuracy' => null,
            'avg_point' => null,
        ];
    }

    /**
     * Cadangan lookup nama sub materi untuk snapshot lama yang belum menyimpan `sub_material_name`.
     *
     * @param  list<array<string, mixed>>  $questions
     * @return array<int, string>
     */
    private function resolveFallbackSubMaterialNames(array $questions): array
    {
        $missingIds = [];

        foreach ($questions as $question) {
            $name = trim((string) ($question['sub_material_name'] ?? ''));
            $id = (int) ($question['sub_material_id'] ?? 0);
            if ($name === '' && $id > 0) {
                $missingIds[] = $id;
            }
        }

        $missingIds = array_values(array_unique($missingIds));
        if ($missingIds === []) {
            return [];
        }

        return SubMaterial::query()
            ->whereIn('id', $missingIds)
            ->pluck('name', 'id')
            ->map(static fn ($name): string => (string) $name)
            ->all();
    }
}
