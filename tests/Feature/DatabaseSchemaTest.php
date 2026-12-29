<?php

namespace Tests\Feature;

use App\Models\EmailOtp;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_email_otps_and_operators_tables_have_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'id',
            'name',
            'email',
            'phone',
            'gender',
            'birth_date',
            'password',
            'email_verified_at',
            'active_session_token',
        ]));

        $this->assertTrue(Schema::hasColumns('email_otps', [
            'id',
            'user_id',
            'purpose',
            'code_hash',
            'expires_at',
            'attempts',
            'last_sent_at',
        ]));

        $this->assertTrue(Schema::hasColumns('operators', [
            'id',
            'name',
            'username',
            'password',
            'is_active',
        ]));
    }

    public function test_models_factories_and_relationships_work(): void
    {
        $user = User::factory()->create();
        $otp = EmailOtp::factory()->for($user)->create();
        $operator = Operator::factory()->create();

        $this->assertTrue($user->emailOtps->contains($otp));
        $this->assertTrue($otp->user->is($user));
        $this->assertTrue($operator->is_active);
        $this->assertStringStartsWith('62', $user->phone);
        $this->assertContains($user->gender, ['L', 'P']);
    }

    public function test_email_otps_enforces_unique_user_and_purpose(): void
    {
        $user = User::factory()->create();

        EmailOtp::factory()->for($user)->create([
            'purpose' => EmailOtp::PURPOSE_VERIFY,
        ]);

        $this->expectException(QueryException::class);

        EmailOtp::factory()->for($user)->create([
            'purpose' => EmailOtp::PURPOSE_VERIFY,
        ]);
    }

    public function test_users_phone_and_operators_username_are_unique(): void
    {
        User::factory()->create(['phone' => '6281234567890']);

        try {
            User::factory()->create(['phone' => '6281234567890']);
            $this->fail('Duplicate user phone should fail.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        Operator::factory()->create(['username' => 'ops_skd']);

        $this->expectException(QueryException::class);
        Operator::factory()->create(['username' => 'ops_skd']);
    }
}
