<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Entitlement;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscussionGroupLinkTest extends TestCase
{
    use RefreshDatabase;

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

    private function createVerifiedUser(): User
    {
        return User::factory()->create([
            'phone' => '628129999'.random_int(1000, 9999),
            'gender' => 'P',
            'birth_date' => '2001-03-15',
            'email_verified_at' => now(),
            'active_session_token' => 'dev-'.random_int(10000, 99999),
        ]);
    }

    public function test_admin_rejects_non_https_group_url_on_package_and_bundle(): void
    {
        $pkg1 = TryoutPackage::query()->create([
            'name' => 'Paket Satu',
            'slug' => 'paket-satu',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 20000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);
        $pkg2 = TryoutPackage::query()->create([
            'name' => 'Paket Dua',
            'slug' => 'paket-dua',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 25000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        $this->withSession($this->adminSession())
            ->put(route('admin.packages.update', $pkg1), [
                'name' => 'Paket Satu',
                'slug' => 'paket-satu',
                'type' => TryoutPackage::TYPE_CPNS,
                'price' => 20000,
                'status' => TryoutPackage::STATUS_PUBLISHED,
                'group_url' => 'http://chat.whatsapp.com/tidak-aman',
            ])
            ->assertSessionHasErrors('group_url');

        $this->withSession($this->adminSession())
            ->post(route('admin.bundles.store'), [
                'name' => 'Bundling Uji',
                'price' => 40000,
                'status' => Bundle::STATUS_PUBLISHED,
                'package_ids' => [$pkg1->id, $pkg2->id],
                'group_url' => 'http://t.me/tidak_aman',
            ])
            ->assertSessionHasErrors('group_url');

        $this->withSession($this->adminSession())
            ->post(route('admin.bundles.store'), [
                'name' => 'Bundling Uji Aman',
                'price' => 40000,
                'status' => Bundle::STATUS_PUBLISHED,
                'package_ids' => [$pkg1->id, $pkg2->id],
                'group_url' => 'https://t.me/grup_bundling_aman',
            ])
            ->assertRedirect(route('admin.bundles.index'));

        $this->assertDatabaseHas('bundles', [
            'name' => 'Bundling Uji Aman',
            'group_url' => 'https://t.me/grup_bundling_aman',
        ]);
    }

    public function test_group_url_is_only_sent_to_active_entitlement_owners(): void
    {
        $owner = $this->createVerifiedUser();
        $stranger = $this->createVerifiedUser();

        $pkg1 = TryoutPackage::query()->create([
            'name' => 'Paket Grup Rahasia',
            'slug' => 'paket-grup-rahasia',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 30000,
            'group_url' => 'https://chat.whatsapp.com/rahasia-paket-123',
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);
        $pkg2 = TryoutPackage::query()->create([
            'name' => 'Paket Pendamping',
            'slug' => 'paket-pendamping',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 30000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        $bundle = Bundle::query()->create([
            'name' => 'Bundling Grup Rahasia',
            'slug' => 'bundling-grup-rahasia',
            'group_url' => 'https://t.me/rahasia_bundling_456',
            'price' => 50000,
            'status' => Bundle::STATUS_PUBLISHED,
        ]);
        $bundle->packages()->attach([$pkg1->id => ['position' => 1], $pkg2->id => ['position' => 2]]);

        Entitlement::query()->create([
            'user_id' => $owner->id,
            'package_id' => $pkg1->id,
            'bundle_id' => $bundle->id,
            'source' => Entitlement::SOURCE_FREE,
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addDays(10),
        ]);

        // Non-pemilik tidak menerima tautan grup paket maupun bundling
        $this->actingAs($stranger)
            ->withSession(['device_token' => $stranger->active_session_token])
            ->get(route('packages.show', $pkg1))
            ->assertOk()
            ->assertDontSee('https://chat.whatsapp.com/rahasia-paket-123');

        $this->actingAs($stranger)
            ->withSession(['device_token' => $stranger->active_session_token])
            ->get(route('bundles.show', $bundle))
            ->assertOk()
            ->assertDontSee('https://t.me/rahasia_bundling_456');

        // Pemilik aktif menerima tautan grup
        $this->actingAs($owner)
            ->withSession(['device_token' => $owner->active_session_token])
            ->get(route('packages.show', $pkg1))
            ->assertOk()
            ->assertSee('https://chat.whatsapp.com/rahasia-paket-123');

        $this->actingAs($owner)
            ->withSession(['device_token' => $owner->active_session_token])
            ->get(route('bundles.show', $bundle))
            ->assertOk()
            ->assertSee('https://t.me/rahasia_bundling_456');
    }
}
