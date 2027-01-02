<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\TryoutAkbar;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class LeaderboardService
{
    public const AKBAR_PROVISIONAL_CACHE_TTL_SECONDS = 60;

    public const PACKAGE_CACHE_TTL_SECONDS = 60;

    public const AKBAR_FINAL_CACHE_TTL_SECONDS = 300;

    public static function packageCacheKey(int $packageId): string
    {
        return "leaderboard:package:{$packageId}:v1";
    }

    public static function akbarProvisionalCacheKey(int $akbarId): string
    {
        return "leaderboard:akbar:{$akbarId}:provisional:v1";
    }

    public static function akbarFinalCacheKey(int $akbarId): string
    {
        return "leaderboard:akbar:{$akbarId}:final:v1";
    }

    public static function forgetPackageCache(int $packageId): void
    {
        Cache::forget(self::packageCacheKey($packageId));
    }

    /**
     * @return array{
     *     paginator: LengthAwarePaginator,
     *     my_entry: ?array<string, mixed>,
     *     total_participants: int,
     *     is_provisional: bool,
     *     status_label: string,
     *     updated_at: string
     * }
     */
    public function forPackage(
        TryoutPackage $package,
        User $viewer,
        int $page = 1,
        int $perPage = 25,
        string $path = '',
    ): array {
        $payload = Cache::remember(
            self::packageCacheKey($package->id),
            self::PACKAGE_CACHE_TTL_SECONDS,
            fn (): array => [
                'rows' => $this->buildRankedRows($package->id),
                'updated_at' => now()->toIso8601String(),
            ],
        );

        return $this->paginatePayload(
            rows: $payload['rows'],
            viewer: $viewer,
            page: $page,
            perPage: $perPage,
            path: $path,
            isProvisional: false,
            statusLabel: 'Leaderboard Paket (Pengerjaan Pertama)',
            updatedAt: $payload['updated_at'],
        );
    }

    /**
     * @return array{
     *     paginator: LengthAwarePaginator,
     *     my_entry: ?array<string, mixed>,
     *     total_participants: int,
     *     is_provisional: bool,
     *     status_label: string,
     *     updated_at: string
     * }
     */
    public function forAkbar(
        TryoutAkbar $akbar,
        User $viewer,
        int $page = 1,
        int $perPage = 25,
        string $path = '',
        ?Carbon $now = null,
    ): array {
        $now ??= now();
        $hasUnfinished = Attempt::query()
            ->where('package_id', $akbar->package_id)
            ->inProgress()
            ->exists();

        $isProvisional = ! $akbar->hasEnded($now) || $hasUnfinished;
        $cacheKey = $isProvisional
            ? self::akbarProvisionalCacheKey($akbar->id)
            : self::akbarFinalCacheKey($akbar->id);
        $ttl = $isProvisional
            ? self::AKBAR_PROVISIONAL_CACHE_TTL_SECONDS
            : self::AKBAR_FINAL_CACHE_TTL_SECONDS;

        $payload = Cache::remember(
            $cacheKey,
            $ttl,
            fn (): array => [
                'rows' => $this->buildRankedRows($akbar->package_id),
                'updated_at' => $now->toIso8601String(),
            ],
        );

        return $this->paginatePayload(
            rows: $payload['rows'],
            viewer: $viewer,
            page: $page,
            perPage: $perPage,
            path: $path,
            isProvisional: $isProvisional,
            statusLabel: $isProvisional ? 'Leaderboard Sementara' : 'Leaderboard Akhir',
            updatedAt: $payload['updated_at'],
        );
    }

    /**
     * Menyamarkan sebagian nama peserta di server agar privasi terjaga.
     * Email dan nomor WA tidak pernah diambil maupun dikirim ke halaman peserta.
     */
    public static function maskName(string $rawName): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $rawName) ?? '');
        if ($clean === '') {
            return 'Peserta';
        }

        $words = explode(' ', $clean);
        $maskedWords = [];

        foreach ($words as $word) {
            $len = mb_strlen($word);
            if ($len <= 1) {
                $maskedWords[] = $word.'*';
            } elseif ($len === 2) {
                $maskedWords[] = mb_substr($word, 0, 1).'*';
            } else {
                $visible = mb_substr($word, 0, 2);
                $stars = str_repeat('*', min(5, $len - 2));
                $maskedWords[] = $visible.$stars;
            }
        }

        return implode(' ', $maskedWords);
    }

    public static function formatDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%dj %02dm %02dd', $hours, $minutes, $secs);
        }

        return sprintf('%02dm %02dd', $minutes, $secs);
    }

    /**
     * Membangun daftar peringkat dari pengerjaan pertama yang selesai (number = 1).
     * Urutan: total DESC, TKP DESC, TIU DESC, TWK DESC, durasi tercepat ASC.
     *
     * @return list<array<string, mixed>>
     */
    private function buildRankedRows(int $packageId): array
    {
        $records = DB::table('attempts')
            ->join('users', 'users.id', '=', 'attempts.user_id')
            ->where('attempts.package_id', $packageId)
            ->where('attempts.number', 1)
            ->where('attempts.status', Attempt::STATUS_FINISHED)
            ->select([
                'attempts.id',
                'attempts.user_id',
                'attempts.score_total',
                'attempts.score_tkp',
                'attempts.score_tiu',
                'attempts.score_twk',
                'attempts.passed',
                'attempts.started_at',
                'attempts.finished_at',
                'users.name',
            ])
            ->get();

        $mapped = [];
        foreach ($records as $row) {
            $startedTs = $row->started_at ? Carbon::parse($row->started_at)->getTimestamp() : 0;
            $finishedTs = $row->finished_at ? Carbon::parse($row->finished_at)->getTimestamp() : $startedTs;
            $durationSeconds = max(0, $finishedTs - $startedTs);

            $mapped[] = [
                'attempt_id' => (int) $row->id,
                'user_id' => (int) $row->user_id,
                'masked_name' => self::maskName((string) $row->name),
                'score_total' => (int) ($row->score_total ?? 0),
                'score_tkp' => (int) ($row->score_tkp ?? 0),
                'score_tiu' => (int) ($row->score_tiu ?? 0),
                'score_twk' => (int) ($row->score_twk ?? 0),
                'passed' => (bool) $row->passed,
                'duration_seconds' => $durationSeconds,
                'duration_label' => self::formatDuration($durationSeconds),
                'finished_ts' => $finishedTs,
            ];
        }

        usort($mapped, static function (array $a, array $b): int {
            return [$b['score_total'], $b['score_tkp'], $b['score_tiu'], $b['score_twk'], $a['duration_seconds'], $a['finished_ts'], $a['attempt_id']]
                <=> [$a['score_total'], $a['score_tkp'], $a['score_tiu'], $a['score_twk'], $b['duration_seconds'], $b['finished_ts'], $b['attempt_id']];
        });

        $ranked = [];
        foreach ($mapped as $index => $entry) {
            $entry['rank'] = $index + 1;
            unset($entry['finished_ts']);
            $ranked[] = $entry;
        }

        return $ranked;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{
     *     paginator: LengthAwarePaginator,
     *     my_entry: ?array<string, mixed>,
     *     total_participants: int,
     *     is_provisional: bool,
     *     status_label: string,
     *     updated_at: string
     * }
     */
    private function paginatePayload(
        array $rows,
        User $viewer,
        int $page,
        int $perPage,
        string $path,
        bool $isProvisional,
        string $statusLabel,
        string $updatedAt,
    ): array {
        $total = count($rows);
        $currentPage = max(1, $page);
        $offset = ($currentPage - 1) * $perPage;
        $slice = array_slice($rows, $offset, $perPage);

        $myEntry = null;
        foreach ($rows as $entry) {
            if ((int) $entry['user_id'] === (int) $viewer->id) {
                $myEntry = $entry;
                break;
            }
        }

        $paginator = new LengthAwarePaginator(
            items: $slice,
            total: $total,
            perPage: $perPage,
            currentPage: $currentPage,
            options: ['path' => $path ?: request()->url(), 'query' => request()->query()],
        );

        return [
            'paginator' => $paginator,
            'my_entry' => $myEntry,
            'total_participants' => $total,
            'is_provisional' => $isProvisional,
            'status_label' => $statusLabel,
            'updated_at' => $updatedAt,
        ];
    }
}
