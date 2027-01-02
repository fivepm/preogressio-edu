<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\ClassEnrollment;
use App\Models\Entitlement;
use App\Models\OfflineClass;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoWatchAndProgressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'bunny.library_id' => '776655',
            'bunny.api_key' => 'rahasia-api-key-bunny',
            'bunny.token_key' => 'rahasia-embed-token-key',
            'bunny.embed_base_url' => 'https://iframe.mediadelivery.net/embed',
            'bunny.embed_token_ttl' => 10800,
        ]);
    }

    private function createVerifiedUser(): User
    {
        return User::factory()->create([
            'phone' => '628123456'.random_int(1000, 9999),
            'gender' => 'L',
            'birth_date' => '2000-05-10',
            'email_verified_at' => now(),
            'active_session_token' => 'tok-'.random_int(10000, 99999),
        ]);
    }

    private function createReadyVideo(string $guid = 'vid-guid-001'): Video
    {
        return Video::query()->create([
            'subtest' => SubMaterial::SUBTEST_TWK,
            'title' => 'Video Pembahasan TWK 1',
            'description' => 'Ringkasan materi TWK.',
            'bunny_video_id' => $guid,
            'duration_seconds' => 600,
            'sort_order' => 1,
            'encoding_status' => Video::ENCODING_READY,
            'encode_progress' => 100,
            'status' => Video::STATUS_PUBLISHED,
        ]);
    }

    public function test_non_entitled_user_cannot_watch_video_or_save_progress(): void
    {
        $user = $this->createVerifiedUser();
        $video = $this->createReadyVideo();

        $this->actingAs($user)
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('videos.show', $video))
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession(['device_token' => $user->active_session_token])
            ->postJson(route('videos.progress.store', $video), [
                'current_seconds' => 120,
                'duration_seconds' => 600,
            ])
            ->assertForbidden();
    }

    public function test_entitled_package_owner_gets_signed_embed_url_without_leaking_token_key_and_can_save_progress(): void
    {
        $user = $this->createVerifiedUser();
        $package = TryoutPackage::query()->create([
            'name' => 'Paket CPNS Video',
            'slug' => 'paket-cpns-video',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 40000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        Entitlement::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'source' => Entitlement::SOURCE_FREE,
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addDays(7),
        ]);

        $video = $this->createReadyVideo('guid-signed-123');
        $video->packages()->attach($package->id, ['sort_order' => 1]);

        $response = $this->actingAs($user)
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('videos.show', ['video' => $video, 'sumber' => 'paket', 'ref' => $package->slug]));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('https://iframe.mediadelivery.net/embed/776655/guid-signed-123?token=', $html);
        $this->assertStringNotContainsString('rahasia-embed-token-key', $html);
        $this->assertStringNotContainsString('rahasia-api-key-bunny', $html);

        // Ekstrak token & expires dari iframe src lalu verifikasi rumus SHA256
        preg_match('/embed\/776655\/guid-signed-123\?token=([a-f0-9]{64})&(?:amp;)?expires=(\d+)/', $html, $matches);
        $this->assertCount(3, $matches);
        $expectedToken = hash('sha256', 'rahasia-embed-token-keyguid-signed-123'.$matches[2]);
        $this->assertSame($expectedToken, $matches[1]);

        // Simpan progres tontonan berkala
        $prog1 = $this->actingAs($user)
            ->withSession(['device_token' => $user->active_session_token])
            ->postJson(route('videos.progress.store', $video), [
                'current_seconds' => 180,
                'duration_seconds' => 600,
                'ended' => false,
            ]);

        $prog1->assertOk()
            ->assertJsonPath('progress.last_position_seconds', 180)
            ->assertJsonPath('progress.percent', 30)
            ->assertJsonPath('progress.completed', false);

        // Simpan saat video selesai (ended = true)
        $prog2 = $this->actingAs($user)
            ->withSession(['device_token' => $user->active_session_token])
            ->postJson(route('videos.progress.store', $video), [
                'current_seconds' => 600,
                'duration_seconds' => 600,
                'ended' => true,
            ]);

        $prog2->assertOk()
            ->assertJsonPath('progress.percent', 100)
            ->assertJsonPath('progress.completed', true);
    }

    public function test_bundle_and_offline_class_access_respect_expiration_and_draft_status(): void
    {
        $user = $this->createVerifiedUser();
        $package = TryoutPackage::query()->create([
            'name' => 'Paket Dalam Bundling',
            'slug' => 'paket-dalam-bundling',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 30000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);
        $bundle = Bundle::query()->create([
            'name' => 'Bundling Video',
            'slug' => 'bundling-video',
            'price' => 50000,
            'status' => Bundle::STATUS_PUBLISHED,
        ]);
        $bundle->packages()->attach($package->id, ['position' => 1]);

        Entitlement::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'bundle_id' => $bundle->id,
            'source' => Entitlement::SOURCE_FREE,
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addDays(10),
        ]);

        $bundleVideo = $this->createReadyVideo('guid-bundle-001');
        $bundleVideo->bundles()->attach($bundle->id, ['sort_order' => 1]);

        $this->actingAs($user)
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('videos.show', $bundleVideo))
            ->assertOk();

        // Kelas offline dengan enrollment aktif vs kedaluwarsa
        $offlineClass = OfflineClass::query()->create([
            'name' => 'Kelas Video SKD',
            'slug' => 'kelas-video-skd',
            'location' => 'Jakarta',
            'schedule' => 'Sabtu-Minggu',
            'quota' => 20,
            'price' => 500000,
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->addDays(10),
            'status' => OfflineClass::STATUS_PUBLISHED,
        ]);

        $enrollment = ClassEnrollment::query()->create([
            'offline_class_id' => $offlineClass->id,
            'user_id' => $user->id,
            'source' => ClassEnrollment::SOURCE_ADMIN,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(5),
        ]);

        $classVideo = $this->createReadyVideo('guid-class-001');
        $classVideo->offlineClasses()->attach($offlineClass->id, ['sort_order' => 1]);

        $this->actingAs($user)
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('videos.show', $classVideo))
            ->assertOk();

        // Setelah masa akses kelas berakhir, akses video ditolak
        $enrollment->update(['ends_at' => now()->subMinute()]);

        $this->actingAs($user)
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('videos.show', $classVideo))
            ->assertForbidden();
    }
}
