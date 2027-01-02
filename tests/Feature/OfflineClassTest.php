<?php

namespace Tests\Feature;

use App\Models\ClassEnrollment;
use App\Models\Entitlement;
use App\Models\OfflineClass;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Models\Video;
use App\Services\Paycraft\PaycraftWebhookProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OfflineClassTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'paycraft.base_url' => 'https://paysandbox.craftivelabs.com',
            'paycraft.api_key' => 'test-paycraft-key',
            'paycraft.enabled_methods' => ['qris'],
            'bunny.library_id' => '554433',
            'bunny.token_key' => 'tok-key-class',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function adminSession(): array
    {
        return [
            'admin_authenticated' => true,
            'admin_username' => 'admin',
        ];
    }

    private function createVerifiedUser(string $email): User
    {
        return User::factory()->create([
            'email' => $email,
            'phone' => '628135555'.random_int(1000, 9999),
            'gender' => 'L',
            'birth_date' => '2000-01-01',
            'email_verified_at' => now(),
            'active_session_token' => 'dev-'.random_int(10000, 99999),
        ]);
    }

    public function test_admin_crud_manual_enrollment_extend_access_and_non_shortening_entitlement(): void
    {
        $packageLong = TryoutPackage::query()->create([
            'name' => 'Paket Lama Selamanya',
            'slug' => 'paket-lama-selamanya',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);
        $packageShort = TryoutPackage::query()->create([
            'name' => 'Paket Bonus Kelas',
            'slug' => 'paket-bonus-kelas',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);
        $video = Video::query()->create([
            'subtest' => SubMaterial::SUBTEST_TWK,
            'title' => 'Video Kelas 1',
            'bunny_video_id' => 'guid-cls-vid-1',
            'duration_seconds' => 300,
            'encoding_status' => Video::ENCODING_READY,
            'encode_progress' => 100,
            'status' => Video::STATUS_PUBLISHED,
        ]);

        // Validasi group_url harus https
        $this->withSession($this->adminSession())
            ->post(route('admin.classes.store'), [
                'name' => 'Kelas Intensif Jogja',
                'location' => 'Yogyakarta',
                'schedule' => 'Senin-Jumat 16.00',
                'quota' => 2,
                'price' => 500000,
                'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'ends_at' => now()->addDays(15)->format('Y-m-d H:i:s'),
                'group_url' => 'http://chat.whatsapp.com/tidak-https',
                'status' => OfflineClass::STATUS_PUBLISHED,
            ])
            ->assertSessionHasErrors('group_url');

        // Buat kelas valid
        $classEnds = now()->addDays(15)->startOfMinute();
        $this->withSession($this->adminSession())
            ->post(route('admin.classes.store'), [
                'name' => 'Kelas Intensif Jogja',
                'location' => 'Yogyakarta',
                'schedule' => 'Senin-Jumat 16.00',
                'quota' => 2,
                'price' => 500000,
                'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'ends_at' => $classEnds->format('Y-m-d H:i:s'),
                'group_url' => 'https://chat.whatsapp.com/grup-kelas-jogja',
                'status' => OfflineClass::STATUS_PUBLISHED,
                'package_ids' => [$packageLong->id, $packageShort->id],
                'video_ids' => [$video->id],
            ])
            ->assertRedirect();

        $offlineClass = OfflineClass::query()->where('name', 'Kelas Intensif Jogja')->firstOrFail();

        // Peserta sudah punya akses selamanya (ends_at = null) untuk packageLong
        $user = $this->createVerifiedUser('peserta.kelas@example.com');
        Entitlement::query()->create([
            'user_id' => $user->id,
            'package_id' => $packageLong->id,
            'source' => Entitlement::SOURCE_ADMIN,
            'starts_at' => now()->subDays(5),
            'ends_at' => null,
        ]);

        // Admin menambahkan peserta manual
        $this->withSession($this->adminSession())
            ->post(route('admin.classes.participants.store', $offlineClass), [
                'email' => $user->email,
                'note' => 'Bayar tunai',
            ])
            ->assertRedirect(route('admin.classes.show', $offlineClass));

        $enrollment = ClassEnrollment::query()
            ->where('offline_class_id', $offlineClass->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        // Akses lama selamanya tidak dipersingkat!
        $longEntitlements = Entitlement::query()
            ->where('user_id', $user->id)
            ->where('package_id', $packageLong->id)
            ->where('offline_class_id', $offlineClass->id)
            ->firstOrFail();
        $this->assertNull($longEntitlements->ends_at);

        // Paket bonus kelas berakhir pada ends_at kelas
        $shortEntitlement = Entitlement::query()
            ->where('user_id', $user->id)
            ->where('package_id', $packageShort->id)
            ->where('offline_class_id', $offlineClass->id)
            ->firstOrFail();
        $this->assertSame($classEnds->format('Y-m-d'), $shortEntitlement->ends_at->format('Y-m-d'));

        // Peserta melihat tautan grup & video kelas; non-peserta tidak melihat tautan grup
        $stranger = $this->createVerifiedUser('orang.lain@example.com');
        $this->actingAs($stranger)
            ->withSession(['device_token' => $stranger->active_session_token])
            ->get(route('classes.show', $offlineClass))
            ->assertOk()
            ->assertDontSee('https://chat.whatsapp.com/grup-kelas-jogja');

        $this->actingAs($user)
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('classes.show', $offlineClass))
            ->assertOk()
            ->assertSee('https://chat.whatsapp.com/grup-kelas-jogja')
            ->assertSee('Video Kelas 1');

        // Perpanjang masa akses oleh admin ikut memperpanjang entitlement paket bonus kelas
        $extendedDate = now()->addDays(45)->format('Y-m-d');
        $this->withSession($this->adminSession())
            ->patch(route('admin.classes.enrollments.extend', [$offlineClass, $enrollment]), [
                'ends_at' => $extendedDate,
            ])
            ->assertRedirect(route('admin.classes.show', $offlineClass));

        $this->assertSame($extendedDate, $enrollment->fresh()->ends_at->format('Y-m-d'));
        $this->assertSame($extendedDate, $shortEntitlement->fresh()->ends_at->format('Y-m-d'));

        // Kelas yang sudah punya peserta tidak bisa dihapus
        $this->withSession($this->adminSession())
            ->delete(route('admin.classes.destroy', $offlineClass))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('offline_classes', ['id' => $offlineClass->id]);
    }

    public function test_quota_holds_pending_order_seats_and_late_payment_when_full_becomes_needs_review(): void
    {
        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/qris' => Http::response([
                'ref' => 'QRIS-CLS-001',
                'status' => 'pending',
                'amount' => 300000,
                'admin_fee' => 2000,
                'grand_total' => 302000,
                'qr_content' => '000201010212...',
                'expired_at' => now()->addMinutes(30)->toIso8601String(),
            ], 200),
        ]);

        $offlineClass = OfflineClass::query()->create([
            'name' => 'Kelas Kuota 1 Kursi',
            'slug' => 'kelas-kuota-1-kursi',
            'location' => 'Surabaya',
            'schedule' => 'Sabtu',
            'quota' => 1,
            'price' => 300000,
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(20),
            'status' => OfflineClass::STATUS_PUBLISHED,
        ]);

        $user1 = $this->createVerifiedUser('user1.cls@example.com');
        $user2 = $this->createVerifiedUser('user2.cls@example.com');

        // User 1 checkout -> membuat order pending yang menahan 1 kursi
        $this->actingAs($user1)
            ->withSession(['device_token' => $user1->active_session_token])
            ->post(route('classes.checkout', $offlineClass), [
                'method' => 'qris',
            ])
            ->assertRedirect();

        $order1 = Order::query()->where('user_id', $user1->id)->firstOrFail();
        $this->assertSame(Order::STATUS_PENDING, $order1->status);
        $this->assertSame(1, $offlineClass->occupiedSeatsCount());
        $this->assertSame(0, $offlineClass->remainingSeats());

        // User 2 mencoba mendaftar saat kursi ditahan order pending user 1 -> ditolak!
        $this->actingAs($user2)
            ->withSession(['device_token' => $user2->active_session_token])
            ->post(route('classes.checkout', $offlineClass), [
                'method' => 'qris',
            ])
            ->assertSessionHasErrors('class');

        // Simulasikan order 1 kedaluwarsa, lalu user 2 berhasil terdaftar (memenuhi kuota 1/1)
        $order1->update([
            'status' => Order::STATUS_EXPIRED,
            'expires_at' => now()->subMinute(),
        ]);

        ClassEnrollment::query()->create([
            'offline_class_id' => $offlineClass->id,
            'user_id' => $user2->id,
            'source' => ClassEnrollment::SOURCE_ADMIN,
            'starts_at' => now(),
            'ends_at' => $offlineClass->ends_at,
        ]);

        // Pembayaran terlambat untuk order1 masuk saat kuota sudah penuh -> harus ditandai needs_review!
        /** @var PaycraftWebhookProcessor $processor */
        $processor = app(PaycraftWebhookProcessor::class);
        $result = $processor->applyVerifiedProviderState($order1, [
            'ref' => $order1->payment->ref,
            'ref_client' => $order1->ref_client,
            'amount' => $order1->amount,
            'grand_total' => $order1->grand_total,
            'status' => 'paid',
            'total_received' => $order1->grand_total,
            'raw' => ['status' => 'paid'],
        ]);

        $this->assertSame('needs_review', $result['status']);
        $this->assertSame(Order::STATUS_NEEDS_REVIEW, $order1->fresh()->status);
        $this->assertFalse($user1->hasActiveClassEnrollment($offlineClass));
    }

    public function test_existing_voucher_works_for_offline_class_and_activates_package_and_video(): void
    {
        $package = TryoutPackage::query()->create([
            'name' => 'Paket Voucher Kelas',
            'slug' => 'paket-voucher-kelas',
            'type' => TryoutPackage::TYPE_KEDINASAN,
            'price' => 45000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);
        $video = Video::query()->create([
            'subtest' => SubMaterial::SUBTEST_TIU,
            'title' => 'Video Voucher Kelas',
            'bunny_video_id' => 'guid-voucher-vid',
            'duration_seconds' => 420,
            'encoding_status' => Video::ENCODING_READY,
            'encode_progress' => 100,
            'status' => Video::STATUS_PUBLISHED,
        ]);
        $offlineClass = OfflineClass::query()->create([
            'name' => 'Kelas Beasiswa Voucher',
            'slug' => 'kelas-beasiswa-voucher',
            'location' => 'Semarang',
            'schedule' => 'Minggu',
            'quota' => 10,
            'price' => 750000,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(30),
            'status' => OfflineClass::STATUS_PUBLISHED,
        ]);
        $offlineClass->packages()->attach($package->id, ['position' => 1]);
        $offlineClass->videos()->attach($video->id, ['sort_order' => 1]);

        PromoCode::query()->create([
            'code' => 'KELASGRATIS100',
            'name' => 'Beasiswa Kelas Penuh',
            'target_scope' => PromoCode::SCOPE_CLASS_PROGRAM,
            'discount_type' => PromoCode::TYPE_PERCENT,
            'discount_value' => 100,
            'usage_limit' => 5,
            'per_user_limit' => 1,
            'is_active' => true,
        ]);

        $user = $this->createVerifiedUser('voucher.kelas@example.com');

        // Cek promo valid
        $this->actingAs($user)
            ->withSession(['device_token' => $user->active_session_token])
            ->postJson(route('classes.promo.check', $offlineClass), [
                'promo_code' => 'KELASGRATIS100',
            ])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('final_amount', 0);

        // Checkout dengan voucher 100% langsung aktif tanpa Paycraft
        $this->actingAs($user)
            ->withSession(['device_token' => $user->active_session_token])
            ->post(route('classes.checkout', $offlineClass), [
                'promo_code' => 'KELASGRATIS100',
            ])
            ->assertRedirect(route('classes.show', $offlineClass));

        $this->assertTrue($user->hasActiveClassEnrollment($offlineClass));
        $this->assertTrue($user->hasActiveEntitlement($package));

        // Video kelas juga langsung dapat ditonton
        $this->actingAs($user)
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('videos.show', $video))
            ->assertOk();
    }
}
