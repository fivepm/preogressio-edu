<?php

namespace Tests\Feature\Phase6;

use App\Models\Attempt;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\TryoutAkbar;
use App\Models\User;
use App\Services\Paycraft\PaycraftWebhookProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Exam\Concerns\CreatesFullPackage;
use Tests\TestCase;

class TryoutAkbarExamTest extends TestCase
{
    use CreatesFullPackage;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'paycraft.base_url' => 'https://paysandbox.craftivelabs.com',
            'paycraft.api_key' => 'sandbox-akbar-key',
        ]);
    }

    private function createParticipant(string $email = 'akbar-user@example.com'): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'phone' => '62815'.random_int(10000000, 99999999),
            'gender' => 'L',
            'birth_date' => '2000-01-01',
            'email_verified_at' => now(),
            'active_session_token' => 'tok-akb-'.random_int(100, 999),
        ]);

        $this->withSession(['device_token' => $user->active_session_token]);

        return $user;
    }

    public function test_registration_cutoff_caps_order_expiry_and_marks_late_payment_as_needs_review(): void
    {
        $user = $this->createParticipant();
        $pkg = $this->createReadyPublishedPackage(['is_akbar_only' => true, 'is_open_for_sale' => false]);

        // Jadwal selesai 115 menit lagi -> batas pendaftaran 10 menit lagi (115 - 105 = 10 menit)
        $startsAt = now()->subMinutes(5);
        $endsAt = now()->addMinutes(115)->startOfSecond();

        $akbar = TryoutAkbar::query()->create([
            'name' => 'Try Out Akbar Batas Daftar',
            'slug' => 'to-akbar-batas-daftar',
            'package_id' => $pkg->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'price' => 25000,
            'status' => TryoutAkbar::STATUS_PUBLISHED,
        ]);

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/qris' => Http::response([
                'data' => [
                    'ref' => 'QRS-AKB-01',
                    'qris_data' => '000201010212...',
                    'admin_fee' => 1000,
                    'grand_total' => 26000,
                    'status' => 'pending',
                    // Provider memberi expired 30 menit lagi, padahal pendaftaran tutup 10 menit lagi
                    'expired_at' => now()->addMinutes(30)->toIso8601String(),
                ],
            ], 200),
        ]);

        $res = $this->actingAs($user)
            ->post(route('akbar.checkout', $akbar), ['method' => 'qris']);

        $order = Order::query()->where('tryout_akbar_id', $akbar->id)->firstOrFail();
        $res->assertRedirect(route('orders.show', $order));

        // Batas bayar order TIDAK BOLEH melewati batas pendaftaran (ends_at - 105 menit)
        $this->assertTrue($order->expires_at->lessThanOrEqualTo($akbar->registrationClosesAt()));

        // Geser waktu melewati batas pendaftaran -> checkout baru ditolak & webhook bayar ditandai needs_review
        Carbon::setTestNow($akbar->registrationClosesAt()->addMinute());

        $user2 = $this->createParticipant('late@example.com');
        $this->actingAs($user2)
            ->withSession(['device_token' => $user2->active_session_token])
            ->post(route('akbar.checkout', $akbar), ['method' => 'qris'])
            ->assertRedirect(route('akbar.show', $akbar))
            ->assertSessionHas('error');

        $webhookResult = app(PaycraftWebhookProcessor::class)->applyVerifiedProviderState($order, [
            'ref' => 'QRS-AKB-01',
            'ref_client' => $order->ref_client,
            'amount' => 25000,
            'grand_total' => 26000,
            'status' => 'paid',
            'total_received' => 26000,
            'raw' => ['status' => 'paid'],
        ]);

        $this->assertSame('needs_review', $webhookResult['status']);
        $this->assertSame(Order::STATUS_NEEDS_REVIEW, $order->fresh()->status);
        $this->assertFalse($user->hasActiveAkbarEntitlement($akbar));

        Carbon::setTestNow();
    }

    public function test_akbar_exam_schedule_warning_one_attempt_and_locked_review_until_end(): void
    {
        $user = $this->createParticipant();
        $pkg = $this->createReadyPublishedPackage(['is_akbar_only' => true, 'is_open_for_sale' => false]);

        $startsAt = now()->addHour()->startOfSecond();
        $endsAt = $startsAt->copy()->addMinutes(120);

        $akbar = TryoutAkbar::query()->create([
            'name' => 'Try Out Akbar Nasional',
            'slug' => 'to-akbar-nasional',
            'package_id' => $pkg->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'price' => 20000,
            'status' => TryoutAkbar::STATUS_PUBLISHED,
        ]);

        // Daftar gratis pakai promo 100%
        PromoCode::query()->create([
            'code' => 'AKBAR100',
            'name' => 'Beasiswa Akbar',
            'target_scope' => PromoCode::SCOPE_TRYOUT_AKBAR,
            'discount_type' => PromoCode::TYPE_PERCENT,
            'discount_value' => 100,
            'usage_limit' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('akbar.checkout', $akbar), [
                'method' => 'qris',
                'promo_code' => 'AKBAR100',
            ])
            ->assertRedirect(route('akbar.show', $akbar));

        $this->assertTrue($user->hasActiveAkbarEntitlement($akbar));

        // 1. Sebelum jadwal mulai -> tidak bisa mulai ujian (403)
        $this->actingAs($user)
            ->post(route('exam.start', $pkg))
            ->assertForbidden();

        // 2. Masuk ke jadwal saat sisa waktu tinggal 60 menit (< 100 menit)
        Carbon::setTestNow($endsAt->copy()->subMinutes(60));

        // Halaman detail menampilkan peringatan sisa waktu < 100 menit
        $this->actingAs($user)
            ->get(route('akbar.show', $akbar))
            ->assertOk()
            ->assertSee('Peringatan: Sisa waktu jadwal kurang dari 100 menit');

        // Mulai ujian -> berhasil dan deadline_at tidak melewati ends_at
        $startRes = $this->actingAs($user)->post(route('exam.start', $pkg));
        $attempt = Attempt::query()->where('user_id', $user->id)->where('package_id', $pkg->id)->firstOrFail();
        $startRes->assertRedirect(route('exam.show', $attempt));
        $this->assertTrue($attempt->deadline_at->equalTo($endsAt));

        // Selesaikan ujian saat jadwal masih berlangsung
        $this->actingAs($user)
            ->post(route('exam.finish', $attempt))
            ->assertRedirect(route('exam.result', $attempt));

        // 3. Tidak boleh mulai ujian kedua kali (satu kali pengerjaan saja)
        $this->actingAs($user)
            ->post(route('exam.start', $pkg))
            ->assertForbidden();

        // 4. Sebelum jadwal selesai: pembahasan, report, dan media pembahasan TERKUNCI (403)
        $this->actingAs($user)
            ->get(route('exam.review', $attempt))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('exam.report', $attempt))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('exam.media.show', [$attempt, 1, 'explanation']))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('exam.result', $attempt))
            ->assertOk()
            ->assertSee('Pembahasan, KEY MASTER, dan Report masih dikunci')
            ->assertDontSee('Lihat Pembahasan dan KEY MASTER');

        // 5. Setelah jadwal selesai -> pembahasan dan report TERBUKA (200)
        Carbon::setTestNow($endsAt->copy()->addMinute());

        $this->actingAs($user)
            ->get(route('exam.review', $attempt))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('exam.report', $attempt))
            ->assertOk();

        Carbon::setTestNow();
    }
}
