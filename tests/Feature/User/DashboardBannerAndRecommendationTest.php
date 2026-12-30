<?php

namespace Tests\Feature\User;

use App\Models\DashboardBanner;
use App\Models\Entitlement;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardBannerAndRecommendationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_dashboard_banners_and_media_access_is_controlled(): void
    {
        Storage::fake('local');

        $adminSession = ['admin_authenticated' => true];

        // 1. Admin creates active banner
        $this->withSession($adminSession)
            ->post(route('admin.banners.store'), [
                'title' => 'Promo Try Out SKD 2026',
                'image' => UploadedFile::fake()->image('banner-1.jpg', 1600, 500),
                'link_url' => '/paket',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.banners.index'))
            ->assertSessionHas('status');

        $banner = DashboardBanner::query()->firstOrFail();
        $firstImagePath = $banner->image;
        Storage::disk('local')->assertExists($firstImagePath);

        // Active banner image is accessible
        $this->get(route('dashboard-banners.image', $banner))->assertOk();

        // 2. Admin updates banner and replaces image -> old image deleted
        $this->withSession($adminSession)
            ->put(route('admin.banners.update', $banner), [
                'title' => 'Promo SKD Terbaru',
                'image' => UploadedFile::fake()->image('banner-2.png', 1600, 500),
                'link_url' => 'https://progressio.id/promo',
                'sort_order' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.banners.index'))
            ->assertSessionHas('status');

        $banner->refresh();
        $secondImagePath = $banner->image;
        $this->assertSame('Promo SKD Terbaru', $banner->title);
        $this->assertNotSame($firstImagePath, $secondImagePath);
        Storage::disk('local')->assertMissing($firstImagePath);
        Storage::disk('local')->assertExists($secondImagePath);

        // 3. Toggle inactive -> non-admin gets 404 on image, admin still gets 200
        $this->withSession($adminSession)
            ->patch(route('admin.banners.toggle', $banner))
            ->assertRedirect(route('admin.banners.index'));

        $banner->refresh();
        $this->assertFalse($banner->is_active);
        $this->withSession($adminSession)->get(route('dashboard-banners.image', $banner))->assertOk();

        $this->flushSession();
        $this->get(route('dashboard-banners.image', $banner))->assertNotFound();

        // 4. Admin deletes banner -> file removed
        $this->withSession($adminSession)
            ->delete(route('admin.banners.destroy', $banner))
            ->assertRedirect(route('admin.banners.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('dashboard_banners', ['id' => $banner->id]);
        Storage::disk('local')->assertMissing($secondImagePath);
    }

    public function test_dashboard_shows_banner_carousel_and_purchasable_package_recommendations(): void
    {
        Storage::fake('local');

        $user = User::factory()->create([
            'active_session_token' => str_repeat('c', 60),
        ]);

        // Create 1 active banner -> no prev/next arrows yet
        $banner1Path = UploadedFile::fake()->image('b1.jpg', 1600, 500)->store('dashboard-banners', 'local');
        $banner1 = DashboardBanner::query()->create([
            'title' => 'Banner Promo Pertama',
            'image' => $banner1Path,
            'link_url' => '/paket',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $inactivePath = UploadedFile::fake()->image('b-off.jpg', 1600, 500)->store('dashboard-banners', 'local');
        DashboardBanner::query()->create([
            'title' => 'Banner Nonaktif',
            'image' => $inactivePath,
            'sort_order' => 0,
            'is_active' => false,
        ]);

        $ownedPackage = TryoutPackage::query()->create([
            'name' => 'Paket Sudah Dimiliki',
            'slug' => 'paket-sudah-dimiliki',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);
        Entitlement::query()->create([
            'user_id' => $user->id,
            'package_id' => $ownedPackage->id,
            'source' => Entitlement::SOURCE_ORDER,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(30),
        ]);

        $recommendedPackage = TryoutPackage::query()->create([
            'name' => 'Paket Rekomendasi SKD',
            'slug' => 'paket-rekomendasi-skd',
            'description' => 'Latihan SKD lengkap 110 soal.',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 100000,
            'discount_amount' => 40000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        $responseSingle = $this->actingAs($user, 'web')
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('dashboard'));

        $responseSingle->assertOk()
            ->assertSee('Banner Promo Pertama')
            ->assertDontSee('Banner Nonaktif')
            ->assertDontSee('data-banner-prev', false)
            ->assertDontSee('data-banner-next', false)
            ->assertSee('Rekomendasi Untukmu!')
            ->assertSee('Paket Rekomendasi SKD')
            ->assertSee('-40%')
            ->assertDontSee('Paket Sudah Dimiliki');

        // Add second active banner -> floating prev/next arrows & dots appear
        $banner2Path = UploadedFile::fake()->image('b2.jpg', 1600, 500)->store('dashboard-banners', 'local');
        DashboardBanner::query()->create([
            'title' => 'Banner Promo Kedua',
            'image' => $banner2Path,
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $responseMultiple = $this->actingAs($user, 'web')
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('dashboard'));

        $responseMultiple->assertOk()
            ->assertSee('Banner Promo Pertama')
            ->assertSee('Banner Promo Kedua')
            ->assertSee('data-banner-prev', false)
            ->assertSee('data-banner-next', false)
            ->assertSee('data-banner-dot="0"', false)
            ->assertSee('data-banner-dot="1"', false);
    }
}
