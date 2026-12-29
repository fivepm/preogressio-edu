<?php

namespace Tests\Feature\Payment;

use App\Models\AuditLog;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Models\WebhookLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExpiryAndAdminTransactionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'progressio.admin.path' => 'panel-rahasia',
            'progressio.admin.username' => 'superadmin',
            'paycraft.base_url' => 'https://paysandbox.craftivelabs.com',
            'paycraft.api_key' => 'sandbox-key-expire',
            'paycraft.paid_statuses' => ['paid', 'completed'],
        ]);
    }

    public function test_expire_command_rechecks_va_and_expires_unpaid_overdue_orders(): void
    {
        $user = User::factory()->create();
        $package = TryoutPackage::query()->create([
            'name' => 'Paket Kedaluwarsa',
            'slug' => 'paket-kedaluwarsa',
            'type' => 'cpns',
            'price' => 50000,
            'status' => 'published',
        ]);

        $unpaidOrder = Order::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-EXP-1',
            'amount' => 50000,
            'admin_fee' => 4000,
            'grand_total' => 54000,
            'status' => Order::STATUS_PENDING,
            'expires_at' => now()->subMinutes(10),
        ]);
        $unpaidOrder->payment()->create([
            'method' => Payment::METHOD_VA,
            'bank_code' => 'BRI',
            'ref' => 'VA-EXP-1',
            'provider_status' => 'pending',
        ]);

        $latePaidOrder = Order::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-LATE-2',
            'amount' => 50000,
            'admin_fee' => 4000,
            'grand_total' => 54000,
            'status' => Order::STATUS_PENDING,
            'expires_at' => now()->subMinutes(5),
        ]);
        $latePaidOrder->payment()->create([
            'method' => Payment::METHOD_VA,
            'bank_code' => 'BRI',
            'ref' => 'VA-LATE-2',
            'provider_status' => 'pending',
        ]);

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/va/VA-EXP-1' => Http::response([
                'ref' => 'VA-EXP-1',
                'ref_client' => 'PRG-EXP-1',
                'status' => 'pending',
                'amount' => 50000,
                'grand_total' => 54000,
            ], 200),
            'https://paysandbox.craftivelabs.com/api/v1/payments/va/VA-LATE-2' => Http::response([
                'ref' => 'VA-LATE-2',
                'ref_client' => 'PRG-LATE-2',
                'status' => 'paid',
                'amount' => 50000,
                'grand_total' => 54000,
            ], 200),
        ]);

        $this->artisan('orders:expire-pending')->assertExitCode(0);

        $unpaidOrder->refresh();
        $latePaidOrder->refresh();

        $this->assertSame(Order::STATUS_EXPIRED, $unpaidOrder->status);
        $this->assertSame(Order::STATUS_PAID, $latePaidOrder->status);
        $this->assertTrue($user->hasActiveEntitlement($package));
        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'system',
            'action' => 'order.expired',
            'target_id' => $unpaidOrder->id,
        ]);
    }

    public function test_admin_can_filter_transactions_view_webhook_and_approve_needs_review(): void
    {
        $user = User::factory()->create(['email' => 'peserta.review@example.com']);
        $package = TryoutPackage::query()->create([
            'name' => 'Paket Tinjauan',
            'slug' => 'paket-tinjauan',
            'type' => 'kedinasan',
            'price' => 80000,
            'access_days' => 60,
            'status' => 'published',
        ]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-REV-1',
            'amount' => 80000,
            'admin_fee' => 1000,
            'grand_total' => 81000,
            'status' => Order::STATUS_NEEDS_REVIEW,
        ]);

        $order->payment()->create([
            'method' => Payment::METHOD_QRIS,
            'ref' => 'QRS-REV-1',
            'provider_status' => 'pending',
        ]);

        WebhookLog::query()->create([
            'channel' => 'qris',
            'ref' => 'QRS-REV-1',
            'ref_client' => 'PRG-REV-1',
            'signature_valid' => true,
            'payload' => '{"ref_system":"QRS-REV-1","status":"paid"}',
            'status' => WebhookLog::STATUS_NEEDS_REVIEW,
            'note' => 'Menunggu tinjauan admin.',
        ]);

        $this->withSession(['admin_authenticated' => true])
            ->get(route('admin.transactions.index', ['status' => 'needs_review', 'method' => 'qris']))
            ->assertOk()
            ->assertSee('PRG-REV-1');

        $this->withSession(['admin_authenticated' => true])
            ->get(route('admin.transactions.show', $order))
            ->assertOk()
            ->assertSee('QRS-REV-1')
            ->assertSee('Menunggu tinjauan admin.');

        $this->withSession(['admin_authenticated' => true])
            ->post(route('admin.transactions.approve-review', $order), [
                'note' => 'Cocok dengan mutasi sandbox',
            ])
            ->assertRedirect(route('admin.transactions.show', $order))
            ->assertSessionHas('status');

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertTrue($user->hasActiveEntitlement($package));
        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'admin',
            'action' => 'order.review_approved',
            'target_type' => 'order',
            'target_id' => $order->id,
        ]);
    }

    public function test_admin_can_grant_and_revoke_entitlement_with_audit_logs(): void
    {
        $user = User::factory()->create(['email' => 'peserta.manual@example.com']);
        $package = TryoutPackage::query()->create([
            'name' => 'Paket Manual',
            'slug' => 'paket-manual',
            'type' => 'cpns',
            'price' => 90000,
            'status' => 'published',
        ]);

        $this->withSession(['admin_authenticated' => true])
            ->post(route('admin.entitlements.grant'), [
                'email' => $user->email,
                'package_id' => $package->id,
                'access_days' => 14,
                'note' => 'Akses beasiswa',
            ])
            ->assertRedirect(route('admin.transactions.index'))
            ->assertSessionHas('status');

        $entitlement = Entitlement::query()->first();
        $this->assertNotNull($entitlement);
        $this->assertSame(Entitlement::SOURCE_ADMIN, $entitlement->source);
        $this->assertTrue($user->hasActiveEntitlement($package));
        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'admin',
            'action' => 'entitlement.granted',
            'target_type' => 'entitlement',
            'target_id' => $entitlement->id,
        ]);

        $this->withSession(['admin_authenticated' => true])
            ->patch(route('admin.entitlements.revoke', $entitlement), [
                'note' => 'Refund selesai',
            ])
            ->assertRedirect(route('admin.transactions.index'))
            ->assertSessionHas('status');

        $entitlement->refresh();
        $this->assertNotNull($entitlement->revoked_at);
        $this->assertFalse($user->hasActiveEntitlement($package));
        $this->assertSame(2, AuditLog::query()->count());
        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'admin',
            'action' => 'entitlement.revoked',
            'target_type' => 'entitlement',
            'target_id' => $entitlement->id,
        ]);
    }
}
