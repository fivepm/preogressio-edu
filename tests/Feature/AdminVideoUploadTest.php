<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\OfflineClass;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminVideoUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'bunny.library_id' => '998877',
            'bunny.api_key' => 'secret-bunny-api-key-123',
            'bunny.token_key' => 'secret-bunny-token-key-456',
            'bunny.api_base_url' => 'https://video.bunnycdn.com',
            'bunny.tus_endpoint' => 'https://video.bunnycdn.com/tusupload',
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

    public function test_admin_can_init_video_upload_with_presigned_tus_signature_without_exposing_api_key(): void
    {
        Http::fake([
            'https://video.bunnycdn.com/library/998877/videos' => Http::response([
                'guid' => 'guid-video-001',
                'title' => 'Trik Cepat Silogisme',
                'status' => 0,
            ], 200),
        ]);

        $subMaterial = SubMaterial::query()->create([
            'subtest' => SubMaterial::SUBTEST_TIU,
            'name' => 'Verbal',
        ]);
        $package = TryoutPackage::query()->create([
            'name' => 'Paket TIU 1',
            'slug' => 'paket-tiu-1',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 25000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        $response = $this->withSession($this->adminSession())
            ->postJson(route('admin.videos.init-upload'), [
                'subtest' => 'tiu',
                'sub_material_id' => $subMaterial->id,
                'title' => 'Trik Cepat Silogisme',
                'description' => 'Pembahasan silogisme dasar.',
                'sort_order' => 2,
                'package_ids' => [$package->id],
            ]);

        $response->assertCreated();
        $response->assertJsonPath('video.bunny_video_id', 'guid-video-001');
        $response->assertJsonPath('upload.library_id', '998877');
        $response->assertJsonPath('upload.video_id', 'guid-video-001');
        $response->assertJsonPath('upload.tus_endpoint', 'https://video.bunnycdn.com/tusupload');

        // Verifikasi formula SHA256(library_id + api_key + expiration_time + video_id)
        $expiration = (int) $response->json('upload.expiration_time');
        $expectedSig = hash('sha256', '998877secret-bunny-api-key-123'.$expiration.'guid-video-001');
        $this->assertSame($expectedSig, $response->json('upload.signature'));

        // Pastikan API key dan token key tidak bocor ke respons browser
        $rawContent = $response->getContent();
        $this->assertStringNotContainsString('secret-bunny-api-key-123', $rawContent);
        $this->assertStringNotContainsString('secret-bunny-token-key-456', $rawContent);

        Http::assertSent(function (HttpClientRequest $req): bool {
            return $req->method() === 'POST'
                && $req->url() === 'https://video.bunnycdn.com/library/998877/videos'
                && $req->hasHeader('AccessKey', 'secret-bunny-api-key-123');
        });

        $video = Video::query()->where('bunny_video_id', 'guid-video-001')->firstOrFail();
        $this->assertSame(Video::STATUS_DRAFT, $video->status);
        $this->assertSame(Video::ENCODING_UPLOADING, $video->encoding_status);
        $this->assertSame(1, $video->packages()->count());
    }

    public function test_webhook_never_trusts_payload_and_always_verifies_via_bunny_api(): void
    {
        $video = Video::query()->create([
            'subtest' => SubMaterial::SUBTEST_TWK,
            'title' => 'Materi Pilar Negara',
            'bunny_video_id' => 'guid-video-webhook',
            'encoding_status' => Video::ENCODING_UPLOADING,
            'encode_progress' => 0,
            'status' => Video::STATUS_DRAFT,
        ]);

        // Webhook palsu mengklaim Status=3 (Finished), tetapi API Bunny menyatakan masih Status=2 (Encoding 45%)
        Http::fake([
            'https://video.bunnycdn.com/library/998877/videos/guid-video-webhook' => Http::sequence()
                ->push(['guid' => 'guid-video-webhook', 'status' => 2, 'encodeProgress' => 45, 'length' => 0], 200)
                ->push(['guid' => 'guid-video-webhook', 'status' => 3, 'encodeProgress' => 100, 'length' => 725], 200),
        ]);

        $res1 = $this->postJson(route('webhooks.bunny.stream'), [
            'VideoLibraryId' => 998877,
            'VideoGuid' => 'guid-video-webhook',
            'Status' => 3,
        ]);
        $res1->assertOk();

        $video->refresh();
        $this->assertSame(Video::ENCODING_PROCESSING, $video->encoding_status);
        $this->assertSame(45, $video->encode_progress);

        // Library ID salah ditolak
        $this->postJson(route('webhooks.bunny.stream'), [
            'VideoLibraryId' => 111111,
            'VideoGuid' => 'guid-video-webhook',
            'Status' => 3,
        ])->assertForbidden();

        // Panggilan kedua saat API Bunny benar-benar selesai
        $res2 = $this->postJson(route('webhooks.bunny.stream'), [
            'VideoLibraryId' => 998877,
            'VideoGuid' => 'guid-video-webhook',
            'Status' => 3,
        ]);
        $res2->assertOk();

        $video->refresh();
        $this->assertSame(Video::ENCODING_READY, $video->encoding_status);
        $this->assertSame(100, $video->encode_progress);
        $this->assertSame(725, $video->duration_seconds);
    }

    public function test_video_can_only_be_published_when_encoding_is_ready_and_delete_calls_bunny_api(): void
    {
        $video = Video::query()->create([
            'subtest' => SubMaterial::SUBTEST_TKP,
            'title' => 'Pelayanan Publik',
            'bunny_video_id' => 'guid-video-pub',
            'encoding_status' => Video::ENCODING_PROCESSING,
            'encode_progress' => 60,
            'status' => Video::STATUS_DRAFT,
        ]);

        $bundle = Bundle::query()->create([
            'name' => 'Bundling TKP',
            'slug' => 'bundling-tkp',
            'price' => 50000,
            'status' => Bundle::STATUS_PUBLISHED,
        ]);

        $offlineClass = OfflineClass::query()->create([
            'name' => 'Kelas TKP',
            'slug' => 'kelas-tkp',
            'location' => 'Bandung',
            'schedule' => 'Sabtu',
            'quota' => 20,
            'price' => 200000,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(14),
            'status' => OfflineClass::STATUS_PUBLISHED,
        ]);

        // Gagal terbit karena belum ready
        $this->withSession($this->adminSession())
            ->put(route('admin.videos.update', $video), [
                'subtest' => 'tkp',
                'title' => 'Pelayanan Publik',
                'sort_order' => 1,
                'status' => Video::STATUS_PUBLISHED,
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(Video::STATUS_DRAFT, $video->fresh()->status);

        // Setelah ready, berhasil terbit dan menautkan bundling & kelas
        $video->update(['encoding_status' => Video::ENCODING_READY, 'encode_progress' => 100]);

        $this->withSession($this->adminSession())
            ->put(route('admin.videos.update', $video), [
                'subtest' => 'tkp',
                'title' => 'Pelayanan Publik Final',
                'sort_order' => 3,
                'status' => Video::STATUS_PUBLISHED,
                'bundle_ids' => [$bundle->id],
                'offline_class_ids' => [$offlineClass->id],
            ])
            ->assertRedirect(route('admin.videos.edit', $video));

        $video->refresh();
        $this->assertSame(Video::STATUS_PUBLISHED, $video->status);
        $this->assertSame('Pelayanan Publik Final', $video->title);
        $this->assertSame(1, $video->bundles()->count());
        $this->assertSame(1, $video->offlineClasses()->count());

        // Hapus video juga memanggil DELETE di Bunny Stream
        Http::fake([
            'https://video.bunnycdn.com/library/998877/videos/guid-video-pub' => Http::response('', 200),
        ]);

        $this->withSession($this->adminSession())
            ->delete(route('admin.videos.destroy', $video))
            ->assertRedirect(route('admin.videos.index'));

        Http::assertSent(function (HttpClientRequest $req): bool {
            return $req->method() === 'DELETE'
                && $req->url() === 'https://video.bunnycdn.com/library/998877/videos/guid-video-pub';
        });

        $this->assertDatabaseMissing('videos', ['id' => $video->id]);
    }
}
