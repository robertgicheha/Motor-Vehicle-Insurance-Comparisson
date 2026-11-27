<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PasswordExpiryTest extends TestCase
{
    use RefreshDatabase;

    private function userWithOldPassword(string $role): User
    {
        $user = User::factory()->create(['password_changed_at' => now()->subDays(90)]);
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    public function test_super_admin_can_sign_in_with_an_old_password(): void
    {
        // Admin logins run health checks that make HTTP requests.
        Http::fake();

        $user = $this->userWithOldPassword('super-admin');

        $this->post('/login', ['username' => $user->username, 'password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->isPasswordExpired());
        $this->assertFalse($user->isPasswordExpiringSoon());
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Your password has expired')
            ->assertDontSee('Your password expires soon');
    }

    public function test_other_roles_are_blocked_once_the_password_expires(): void
    {
        foreach (['admin', 'user'] as $role) {
            $user = $this->userWithOldPassword($role);

            $this->post('/login', ['username' => $user->username, 'password' => 'password'])
                ->assertSessionHasErrors('username');

            $this->assertGuest();
        }
    }

    public function test_expired_user_can_reset_the_password_and_sign_in(): void
    {
        $user = $this->userWithOldPassword('user');
        $newPassword = 'Fresh-Password-2026!';

        $this->post(route('password.reset.submit'), [
            'username' => $user->username,
            'current_password' => 'password',
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect(route('password.reset.success'));

        $this->post('/login', ['username' => $user->username, 'password' => $newPassword])
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }
}
