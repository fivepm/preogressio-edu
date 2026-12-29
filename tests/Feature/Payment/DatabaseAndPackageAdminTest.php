<?php

namespace Tests\Feature\Payment;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseAndPackageAdminTest extends TestCase
{
    use RefreshDatabase;

    private string $adminPath = 'panel-rahasia';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'progressio.admin.path' => $this->adminPath,
            'progressio.admin.username' => 'superadmin',
        ]);
    }

    public function test_phase_2_tables_and_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('tryout_packages', [
            'id', 'name', 'slug', 'description', 'type', 'price', 'access_days', 'status', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('orders', [
            'id', 'user_id', 'package_id', 'ref_client', 'amount', 'admin_fee', 'grand_total', 'status', 'expires_at', 'paid_at',
        ]));

        $this->assertTrue(Schema::hasColumns('payments', [
            'id', 'order_id', 'method', 'bank_code', 'ref', 'va_number', 'qris_data', 'checkout_url', 'provider_status', 'raw_response',
        ]));

        $this->assertTrue(Schema::hasColumns('entitlements', [
            'id', 'user_id', 'package_id', 'source', 'order_id', 'starts_at', 'ends_at', 'revoked_at',
        ]));

        $this->assertTrue(Schema::hasColumns('webhook_logs', [
            'id', 'channel', 'ref', 'ref_client', 'signature_valid', 'headers', 'payload', 'status', 'note', 'processed_at',
        ]));

        $this->assertTrue(Schema::hasColumns('audit_logs', [
            'id', 'actor_type', 'actor_identifier', 'action', 'target_type', 'target_id', 'metadata', 'created_at',
        ]));
    }

    public function test_guest_cannot_access_admin_packages(): void
    {
        $this->get(route('admin.packages.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_create_update_and_delete_tryout_package(): void
    {
        $this->withSession(['admin_authenticated' => true])
            ->post(route('admin.packages.store'), [
                'name' => 'Try Out SKD CPNS Batch 1',
                'slug' => '',
                'description' => 'Paket latihan SKD lengkap.',
                'type' => 'cpns',
                'price' => 50000,
                'access_days' => 30,
                'status' => 'published',
            ])
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('status');

        $package = TryoutPackage::query()->first();
        $this->assertNotNull($package);
        $this->assertSame('try-out-skd-cpns-batch-1', $package->slug);
        $this->assertSame(50000, $package->price);
        $this->assertSame(30, $package->access_days);
        $this->assertSame('published', $package->status);

        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'admin',
            'action' => 'package.created',
            'target_type' => 'tryout_package',
            'target_id' => $package->id,
        ]);

        $this->withSession(['admin_authenticated' => true])
            ->get(route('admin.packages.edit', $package))
            ->assertOk()
            ->assertSee('Try Out SKD CPNS Batch 1');

        $this->withSession(['admin_authenticated' => true])
            ->put(route('admin.packages.update', $package), [
                'name' => 'Try Out SKD Kedinasan Batch 1',
                'slug' => 'to-kedinasan-1',
                'description' => 'Update deskripsi',
                'type' => 'kedinasan',
                'price' => 0,
                'access_days' => '',
                'status' => 'draft',
            ])
            ->assertRedirect(route('admin.packages.index'));

        $package->refresh();
        $this->assertSame('to-kedinasan-1', $package->slug);
        $this->assertSame('kedinasan', $package->type);
        $this->assertSame(0, $package->price);
        $this->assertNull($package->access_days);
        $this->assertSame('draft', $package->status);

        $this->assertSame(2, AuditLog::query()->count());

        $this->withSession(['admin_authenticated' => true])
            ->delete(route('admin.packages.destroy', $package))
            ->assertRedirect(route('admin.packages.index'));

        $this->assertDatabaseMissing('tryout_packages', ['id' => $package->id]);
    }

    public function test_admin_cannot_delete_package_that_already_has_orders(): void
    {
        $user = User::factory()->create();
        $package = TryoutPackage::query()->create([
            'name' => 'Paket Bertransaksi',
            'slug' => 'paket-bertransaksi',
            'type' => 'cpns',
            'price' => 75000,
            'status' => 'published',
        ]);

        Order::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-TEST-001',
            'amount' => 75000,
            'admin_fee' => 2500,
            'grand_total' => 77500,
            'status' => Order::STATUS_PENDING,
        ]);

        $this->withSession(['admin_authenticated' => true])
            ->delete(route('admin.packages.destroy', $package))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tryout_packages', ['id' => $package->id]);
    }
}
