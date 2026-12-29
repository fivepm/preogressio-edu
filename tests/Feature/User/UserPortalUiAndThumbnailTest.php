<?php

namespace Tests\Feature\User;

use App\Models\Entitlement;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserPortalUiAndThumbnailTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_replace_and_remove_package_thumbnail_and_user_sees_it_with_new_header(): void
    {
        Storage::fake('local');

        $adminSession = ['admin_authenticated' => true];

        // 1. Admin creates package with thumbnail
        $this->withSession($adminSession)
            ->post(route('admin.packages.store'), [
                'name' => 'Paket SKD Berfoto',
                'slug' => 'paket-skd-berfoto',
                'description' => 'Paket dengan thumbnail.',
                'type' => TryoutPackage::TYPE_CPNS,
                'price' => 0,
                'access_days' => '',
                'status' => TryoutPackage::STATUS_PUBLISHED,
                'thumbnail' => UploadedFile::fake()->image('cover-1.jpg', 800, 450),
            ])
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('status');

        $package = TryoutPackage::query()->where('slug', 'paket-skd-berfoto')->firstOrFail();
        $firstPath = $package->thumbnail;
        $this->assertNotNull($firstPath);
        Storage::disk('local')->assertExists($firstPath);

        // Public thumbnail route serves image for published package
        $this->get(route('packages.thumbnail', $package))->assertOk();

        // 2. User portal renders blue header navigation, textured background, and package thumbnail
        $user = User::factory()->create([
            'active_session_token' => str_repeat('a', 60),
        ]);

        $this->actingAs($user, 'web')
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('user-portal-header', false)
            ->assertSee('user-portal-bg', false)
            ->assertSee('Katalog Paket')
            ->assertSee('Transaksi');

        $this->actingAs($user, 'web')
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('packages.index'))
            ->assertOk()
            ->assertSee('user-portal-header', false)
            ->assertSee($package->thumbnailUrl(), false);

        $this->actingAs($user, 'web')
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee($package->thumbnailUrl(), false);

        // 3. Admin replaces thumbnail -> old file deleted
        $this->withSession($adminSession)
            ->put(route('admin.packages.update', $package), [
                'name' => $package->name,
                'slug' => $package->slug,
                'description' => $package->description,
                'type' => $package->type,
                'passing_twk' => 65,
                'passing_tiu' => 80,
                'passing_tkp' => 166,
                'price' => 0,
                'access_days' => '',
                'status' => TryoutPackage::STATUS_PUBLISHED,
                'thumbnail' => UploadedFile::fake()->image('cover-2.png', 800, 450),
            ])
            ->assertRedirect(route('admin.packages.index'));

        $package->refresh();
        $secondPath = $package->thumbnail;
        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($secondPath);

        // 4. Admin removes thumbnail -> file deleted and route returns 404
        $this->withSession($adminSession)
            ->put(route('admin.packages.update', $package), [
                'name' => $package->name,
                'slug' => $package->slug,
                'description' => $package->description,
                'type' => $package->type,
                'passing_twk' => 65,
                'passing_tiu' => 80,
                'passing_tkp' => 166,
                'price' => 0,
                'access_days' => '',
                'status' => TryoutPackage::STATUS_PUBLISHED,
                'remove_thumbnail' => '1',
            ])
            ->assertRedirect(route('admin.packages.index'));

        $package->refresh();
        $this->assertNull($package->thumbnail);
        Storage::disk('local')->assertMissing($secondPath);
        $this->get(route('packages.thumbnail', $package))->assertNotFound();
    }

    public function test_my_packages_page_and_catalog_button_labels(): void
    {
        $user = User::factory()->create([
            'active_session_token' => str_repeat('b', 60),
        ]);

        $ownedPaid = TryoutPackage::query()->create([
            'name' => 'Paket Berbayar Dimiliki',
            'slug' => 'paket-berbayar-dimiliki',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        $ownedFree = TryoutPackage::query()->create([
            'name' => 'Paket Gratis Dimiliki',
            'slug' => 'paket-gratis-dimiliki',
            'type' => TryoutPackage::TYPE_KEDINASAN,
            'price' => 0,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        $notOwned = TryoutPackage::query()->create([
            'name' => 'Paket Belum Dibeli',
            'slug' => 'paket-belum-dibeli',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 75000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        Entitlement::query()->create([
            'user_id' => $user->id,
            'package_id' => $ownedPaid->id,
            'source' => Entitlement::SOURCE_ORDER,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(30),
        ]);

        Entitlement::query()->create([
            'user_id' => $user->id,
            'package_id' => $ownedFree->id,
            'source' => Entitlement::SOURCE_FREE,
            'starts_at' => now()->subDay(),
            'ends_at' => null,
        ]);

        // Katalog Paket: hanya menampilkan paket yang belum dimiliki dengan tombol "Selengkapnya"
        $this->actingAs($user, 'web')
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('packages.index'))
            ->assertOk()
            ->assertSee('Paket Try Out Saya')
            ->assertSee('Paket Belum Dibeli')
            ->assertSee('Selengkapnya')
            ->assertDontSee('Paket Berbayar Dimiliki')
            ->assertDontSee('Paket Gratis Dimiliki')
            ->assertDontSee('Akses Aktif')
            ->assertDontSee('Lihat Detail Paket')
            ->assertDontSee('Pilih Paket');

        // Halaman Paket Try Out Saya: hanya menampilkan paket yang dimiliki (berbayar + gratis)
        $this->actingAs($user, 'web')
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('packages.mine'))
            ->assertOk()
            ->assertSee('Paket Try Out Saya')
            ->assertSee('Paket Berbayar Dimiliki')
            ->assertSee('Paket Gratis Dimiliki')
            ->assertSee('Buka Paket')
            ->assertDontSee('Paket Belum Dibeli')
            ->assertDontSee('Akses Aktif');
    }
}
