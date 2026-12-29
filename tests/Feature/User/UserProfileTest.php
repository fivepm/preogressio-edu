<?php

namespace Tests\Feature\User;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    private function createParticipant(array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '6281234567890',
            'gender' => 'L',
            'birth_date' => '2001-05-10',
            'password' => 'Password123',
            'email_verified_at' => now(),
            'active_session_token' => 'tok-profile-1',
        ], $overrides));

        $this->withSession(['device_token' => 'tok-profile-1']);

        return $user;
    }

    public function test_header_has_circular_profile_dropdown_and_profile_page_renders_details(): void
    {
        $user = $this->createParticipant();

        $this->actingAs($user, 'web')
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('user-profile-dropdown', false)
            ->assertSee('Profil')
            ->assertSee('Transaksi')
            ->assertSee('Keluar')
            ->assertSee('Budi Santoso')
            ->assertSee('budi@example.com')
            ->assertSee('6281234567890')
            ->assertSee('Laki-laki');
    }

    public function test_user_can_update_profile_data(): void
    {
        $user = $this->createParticipant();

        $this->actingAs($user, 'web')
            ->put(route('profile.update'), [
                'name' => 'Budi Pratama',
                'phone' => '081398765432',
                'gender' => 'L',
                'birth_date' => '2000-08-17',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertSame('Budi Pratama', $user->name);
        $this->assertSame('6281398765432', $user->phone);
        $this->assertSame('2000-08-17', $user->birth_date?->format('Y-m-d'));
    }

    public function test_user_can_upload_replace_and_delete_profile_photo(): void
    {
        Storage::fake('local');
        $user = $this->createParticipant();

        // Upload
        $this->actingAs($user, 'web')
            ->post(route('profile.photo.update'), [
                'photo' => UploadedFile::fake()->image('avatar-1.jpg', 300, 300),
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status');

        $user->refresh();
        $firstPath = $user->profile_photo;
        $this->assertNotNull($firstPath);
        Storage::disk('local')->assertExists($firstPath);

        $this->actingAs($user, 'web')
            ->get(route('profile.photo.show'))
            ->assertOk();

        // Replace -> old deleted
        $this->actingAs($user, 'web')
            ->post(route('profile.photo.update'), [
                'photo' => UploadedFile::fake()->image('avatar-2.png', 300, 300),
            ])
            ->assertRedirect(route('profile.show'));

        $user->refresh();
        $secondPath = $user->profile_photo;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($secondPath);

        // Delete -> file deleted, photo endpoint 404
        $this->actingAs($user, 'web')
            ->delete(route('profile.photo.destroy'))
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertNull($user->profile_photo);
        Storage::disk('local')->assertMissing($secondPath);

        $this->actingAs($user, 'web')
            ->get(route('profile.photo.show'))
            ->assertNotFound();
    }

    public function test_user_can_change_password_and_google_user_can_create_password(): void
    {
        $user = $this->createParticipant(['password' => 'Lama12345']);

        // Wrong current password rejected
        $this->actingAs($user, 'web')
            ->put(route('profile.password.update'), [
                'current_password' => 'Salah9999',
                'new_password' => 'Baru12345',
                'new_password_confirmation' => 'Baru12345',
            ])
            ->assertSessionHasErrors('current_password');

        // Correct current password accepted
        $this->actingAs($user, 'web')
            ->put(route('profile.password.update'), [
                'current_password' => 'Lama12345',
                'new_password' => 'Baru12345',
                'new_password_confirmation' => 'Baru12345',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('Baru12345', (string) $user->fresh()->password));

        // Google-only user (password === null) can set password directly
        $googleUser = $this->createParticipant([
            'email' => 'googleuser@example.com',
            'phone' => '6281999888777',
            'google_id' => 'google-uid-123',
            'password' => null,
        ]);

        $this->actingAs($googleUser, 'web')
            ->put(route('profile.password.update'), [
                'new_password' => 'GooglePass9',
                'new_password_confirmation' => 'GooglePass9',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('GooglePass9', (string) $googleUser->fresh()->password));
    }
}
