<?php

namespace Tests\Feature\Phase6;

use App\Models\Attempt;
use App\Models\Entitlement;
use App\Models\TryoutAkbar;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Services\LeaderboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    private function createParticipant(string $name, string $email, string $phone): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'gender' => 'L',
            'birth_date' => '2000-01-01',
            'email_verified_at' => now(),
            'active_session_token' => 'tok-lb-'.random_int(1000, 9999),
        ]);
    }

    public function test_package_leaderboard_tie_breaking_uses_first_attempt_masks_names_and_blocks_non_owners(): void
    {
        $pkg = TryoutPackage::query()->create([
            'name' => 'Paket SKD Leaderboard',
            'slug' => 'paket-skd-leaderboard',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        // 5 peserta untuk menguji seluruh urutan seri:
        // Total -> TKP -> TIU -> TWK -> durasi tercepat
        $u1 = $this->createParticipant('Alpha Pertama', 'alpha.secret@example.com', '6281111110001');
        $u2 = $this->createParticipant('Beta Kedua', 'beta.secret@example.com', '6281111110002');
        $u3 = $this->createParticipant('Gamma Ketiga', 'gamma.secret@example.com', '6281111110003');
        $u4 = $this->createParticipant('Delta Keempat', 'delta.secret@example.com', '6281111110004');
        $u5 = $this->createParticipant('Epsilon Kelima', 'epsilon.secret@example.com', '6281111110005');
        $outsider = $this->createParticipant('Orang Luar', 'outsider@example.com', '6281111119999');

        foreach ([$u1, $u2, $u3, $u4, $u5] as $u) {
            Entitlement::query()->create([
                'user_id' => $u->id,
                'package_id' => $pkg->id,
                'source' => Entitlement::SOURCE_ORDER,
                'starts_at' => now(),
            ]);
        }

        $baseStart = now()->subHours(2)->startOfSecond();

        // Rank 1: Total 420 (tertinggi)
        Attempt::query()->create([
            'user_id' => $u1->id, 'package_id' => $pkg->id, 'number' => 1, 'status' => Attempt::STATUS_FINISHED,
            'started_at' => $baseStart, 'deadline_at' => $baseStart->copy()->addMinutes(100), 'finished_at' => $baseStart->copy()->addMinutes(80),
            'score_twk' => 100, 'score_tiu' => 130, 'score_tkp' => 190, 'score_total' => 420, 'passed' => true, 'snapshot' => [],
        ]);

        // Rank 2: Total 400, TKP 190, TIU 110, TWK 100 (menang TKP atas u3)
        Attempt::query()->create([
            'user_id' => $u2->id, 'package_id' => $pkg->id, 'number' => 1, 'status' => Attempt::STATUS_FINISHED,
            'started_at' => $baseStart, 'deadline_at' => $baseStart->copy()->addMinutes(100), 'finished_at' => $baseStart->copy()->addMinutes(90),
            'score_twk' => 100, 'score_tiu' => 110, 'score_tkp' => 190, 'score_total' => 400, 'passed' => true, 'snapshot' => [],
        ]);

        // Rank 3: Total 400, TKP 180, TIU 120, TWK 100 (menang TIU atas u4)
        Attempt::query()->create([
            'user_id' => $u3->id, 'package_id' => $pkg->id, 'number' => 1, 'status' => Attempt::STATUS_FINISHED,
            'started_at' => $baseStart, 'deadline_at' => $baseStart->copy()->addMinutes(100), 'finished_at' => $baseStart->copy()->addMinutes(85),
            'score_twk' => 100, 'score_tiu' => 120, 'score_tkp' => 180, 'score_total' => 400, 'passed' => true, 'snapshot' => [],
        ]);

        // Rank 4: Total 400, TKP 180, TIU 110, TWK 110, durasi 50 menit (menang durasi atas u5 yang sama persis skornya!)
        Attempt::query()->create([
            'user_id' => $u4->id, 'package_id' => $pkg->id, 'number' => 1, 'status' => Attempt::STATUS_FINISHED,
            'started_at' => $baseStart, 'deadline_at' => $baseStart->copy()->addMinutes(100), 'finished_at' => $baseStart->copy()->addMinutes(50),
            'score_twk' => 110, 'score_tiu' => 110, 'score_tkp' => 180, 'score_total' => 400, 'passed' => true, 'snapshot' => [],
        ]);

        // Rank 5: Total 400, TKP 180, TIU 110, TWK 110, durasi 70 menit
        Attempt::query()->create([
            'user_id' => $u5->id, 'package_id' => $pkg->id, 'number' => 1, 'status' => Attempt::STATUS_FINISHED,
            'started_at' => $baseStart, 'deadline_at' => $baseStart->copy()->addMinutes(100), 'finished_at' => $baseStart->copy()->addMinutes(70),
            'score_twk' => 110, 'score_tiu' => 110, 'score_tkp' => 180, 'score_total' => 400, 'passed' => true, 'snapshot' => [],
        ]);

        // u5 mengulang (number = 2) dengan skor 500 -> TIDAK BOLEH menggantikan number = 1 di leaderboard!
        Attempt::query()->create([
            'user_id' => $u5->id, 'package_id' => $pkg->id, 'number' => 2, 'status' => Attempt::STATUS_FINISHED,
            'started_at' => $baseStart->copy()->addHour(), 'deadline_at' => $baseStart->copy()->addHours(2), 'finished_at' => $baseStart->copy()->addMinutes(90),
            'score_twk' => 140, 'score_tiu' => 160, 'score_tkp' => 200, 'score_total' => 500, 'passed' => true, 'snapshot' => [],
        ]);

        // Tanpa akses -> 403
        $this->actingAs($outsider)
            ->withSession(['device_token' => $outsider->active_session_token])
            ->get(route('leaderboard.package', $pkg))
            ->assertForbidden();

        // Verifikasi urutan melalui service
        $data = app(LeaderboardService::class)->forPackage($pkg, $u4);
        $orderedUserIds = collect($data['paginator']->items())->pluck('user_id')->all();
        $this->assertSame([$u1->id, $u2->id, $u3->id, $u4->id, $u5->id], $orderedUserIds);
        $this->assertSame(4, $data['my_entry']['rank']);

        // Verifikasi halaman HTTP: nama disamarkan, email & WA TIDAK muncul
        $this->actingAs($u4)
            ->withSession(['device_token' => $u4->active_session_token])
            ->get(route('leaderboard.package', $pkg))
            ->assertOk()
            ->assertSee('#4')
            ->assertSee(LeaderboardService::maskName('Alpha Pertama'))
            ->assertDontSee('Alpha Pertama')
            ->assertDontSee('alpha.secret@example.com')
            ->assertDontSee('6281111110001');
    }

    public function test_akbar_leaderboard_provisional_vs_final_and_access_control(): void
    {
        $pkg = TryoutPackage::query()->create([
            'name' => 'Paket Akbar LB',
            'slug' => 'paket-akbar-lb',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 0,
            'status' => TryoutPackage::STATUS_PUBLISHED,
            'is_akbar_only' => true,
        ]);

        $startsAt = now()->subHour()->startOfSecond();
        $endsAt = now()->addHour()->startOfSecond();
        $akbar = TryoutAkbar::query()->create([
            'name' => 'Try Out Akbar LB',
            'slug' => 'to-akbar-lb',
            'package_id' => $pkg->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'price' => 20000,
            'status' => TryoutAkbar::STATUS_PUBLISHED,
        ]);

        $u1 = $this->createParticipant('Peserta Akbar Satu', 'akbar1@example.com', '6281299990001');
        $u2 = $this->createParticipant('Peserta Akbar Dua', 'akbar2@example.com', '6281299990002');
        $outsider = $this->createParticipant('Bukan Pendaftar', 'nonakbar@example.com', '6281299990009');

        foreach ([$u1, $u2] as $u) {
            Entitlement::query()->create([
                'user_id' => $u->id,
                'package_id' => $pkg->id,
                'tryout_akbar_id' => $akbar->id,
                'source' => Entitlement::SOURCE_ORDER,
                'starts_at' => now(),
            ]);
        }

        // u1 selesai, u2 masih in_progress
        Attempt::query()->create([
            'user_id' => $u1->id, 'package_id' => $pkg->id, 'number' => 1, 'status' => Attempt::STATUS_FINISHED,
            'started_at' => $startsAt, 'deadline_at' => $endsAt, 'finished_at' => $startsAt->copy()->addMinutes(40),
            'score_twk' => 90, 'score_tiu' => 110, 'score_tkp' => 180, 'score_total' => 380, 'passed' => true, 'snapshot' => [],
        ]);
        $u2Attempt = Attempt::query()->create([
            'user_id' => $u2->id, 'package_id' => $pkg->id, 'number' => 1, 'status' => Attempt::STATUS_IN_PROGRESS,
            'active_lock_key' => Attempt::activeLockKeyFor($u2->id, $pkg->id),
            'started_at' => $startsAt, 'deadline_at' => $endsAt, 'snapshot' => [],
        ]);

        // Outsider ditolak (403)
        $this->actingAs($outsider)
            ->withSession(['device_token' => $outsider->active_session_token])
            ->get(route('leaderboard.akbar', $akbar))
            ->assertForbidden();

        // 1. Selama jadwal berlangsung -> Leaderboard Sementara
        $this->actingAs($u1)
            ->withSession(['device_token' => $u1->active_session_token])
            ->get(route('leaderboard.akbar', $akbar))
            ->assertOk()
            ->assertSee('Leaderboard Sementara');

        // 2. Setelah jadwal selesai tapi masih ada pengerjaan in_progress -> masih Leaderboard Sementara
        Carbon::setTestNow($endsAt->copy()->addMinutes(2));
        $this->actingAs($u1)
            ->withSession(['device_token' => $u1->active_session_token])
            ->get(route('leaderboard.akbar', $akbar))
            ->assertOk()
            ->assertSee('Leaderboard Sementara');

        // 3. Setelah semua pengerjaan selesai dinilai -> Leaderboard Akhir
        $u2Attempt->update([
            'status' => Attempt::STATUS_FINISHED,
            'active_lock_key' => null,
            'finished_at' => $endsAt,
            'score_twk' => 100,
            'score_tiu' => 120,
            'score_tkp' => 190,
            'score_total' => 410,
            'passed' => true,
        ]);

        $this->actingAs($u1)
            ->withSession(['device_token' => $u1->active_session_token])
            ->get(route('leaderboard.akbar', $akbar))
            ->assertOk()
            ->assertSee('Leaderboard Akhir')
            ->assertSee('#2');

        Carbon::setTestNow();
    }
}
