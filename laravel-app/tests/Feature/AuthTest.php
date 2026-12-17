<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_sign_in_and_use_token(): void
    {
        $user = User::factory()->create(['username' => 'anna', 'password' => 'Secret123']);

        $token = $this->postJson('/api/signin', ['username' => 'anna', 'password' => 'Secret123'])
            ->assertOk()
            ->assertJsonPath('user.username', 'anna')
            ->assertJsonPath('user.role.slug', 'staff')
            // The menu is built from these right after sign-in
            ->assertJsonPath('user.permissions', ['classes.view', 'students.view', 'enrollments.view'])
            ->assertJsonStructure(['token'])
            ->json('token');

        $this->withToken($token)->getJson('/api/verify')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_wrong_password_and_unknown_username_get_same_error(): void
    {
        User::factory()->create(['username' => 'anna', 'password' => 'Secret123']);

        $wrong = $this->postJson('/api/signin', ['username' => 'anna', 'password' => 'nope'])
            ->assertStatus(422)->json('errors.username.0');
        $unknown = $this->postJson('/api/signin', ['username' => 'ghost', 'password' => 'nope'])
            ->assertStatus(422)->json('errors.username.0');

        $this->assertSame($wrong, $unknown);
    }

    public function test_signin_validation(): void
    {
        $this->postJson('/api/signin', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['username', 'password']);
    }

    public function test_disabled_user_cannot_sign_in(): void
    {
        User::factory()->disabled()->create(['username' => 'dara', 'password' => 'Secret123']);

        $this->postJson('/api/signin', ['username' => 'dara', 'password' => 'Secret123'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['username']);
    }

    public function test_signout_revokes_token(): void
    {
        User::factory()->create(['username' => 'anna', 'password' => 'Secret123']);
        $token = $this->postJson('/api/signin', ['username' => 'anna', 'password' => 'Secret123'])->json('token');

        $this->withToken($token)->postJson('/api/signout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // The auth guard caches the resolved user within one test; reset it before re-checking
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/verify')->assertStatus(401);
    }

    public function test_protected_routes_require_token(): void
    {
        $this->getJson('/api/verify')->assertStatus(401);
        $this->getJson('/api/dashboard')->assertStatus(401);
        $this->getJson('/api/branches')->assertStatus(401);
    }

    public function test_change_password(): void
    {
        User::factory()->create(['username' => 'anna', 'password' => 'Secret123']);
        $token = $this->postJson('/api/signin', ['username' => 'anna', 'password' => 'Secret123'])->json('token');

        $this->withToken($token)->putJson('/api/change/password', [
            'current_password' => 'wrong',
            'new_password' => 'NewSecret456',
            'new_password_confirmation' => 'NewSecret456',
        ])->assertStatus(422)->assertJsonValidationErrors(['current_password']);

        $this->withToken($token)->putJson('/api/change/password', [
            'current_password' => 'Secret123',
            'new_password' => 'NewSecret456',
            'new_password_confirmation' => 'NewSecret456',
        ])->assertOk();

        $this->postJson('/api/signin', ['username' => 'anna', 'password' => 'NewSecret456'])->assertOk();
    }

    public function test_create_admin_command_is_idempotent_and_validates(): void
    {
        $this->artisan('app:create-admin', ['--name' => 'Root', '--username' => 'root', '--password' => 'short'])
            ->assertFailed();

        $this->artisan('app:create-admin', ['--name' => 'Root', '--username' => 'root', '--password' => 'Strong123'])
            ->assertSuccessful();
        $this->assertDatabaseHas('users', ['username' => 'root', 'status' => 'ENABLED']);
        $this->assertTrue(\App\Models\User::where('username', 'root')->first()->isDirector());

        // Running again never overwrites the existing account
        Artisan::call('app:create-admin', ['--name' => 'X', '--username' => 'root', '--password' => 'Other999']);
        $this->postJson('/api/signin', ['username' => 'root', 'password' => 'Strong123'])->assertOk();
    }

    public function test_new_account_signs_in_with_username_only(): void
    {
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson('/api/users', [
            'name' => 'Sok', 'username' => 'sok.reg', 'password' => 'Secret123',
            'role_id' => $this->roleId('admin'), 'branch_id' => \App\Models\Branch::create(['branch_code' => 'B1', 'branch_name' => 'B1', 'phone' => '012345678', 'address' => 'x', 'status' => 'active'])->id, 'status' => 'ENABLED',
        ])->assertStatus(201)->assertJsonMissingPath('user.email');

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/signin', ['username' => 'sok.reg', 'password' => 'Secret123'])
            ->assertOk()->assertJsonPath('user.username', 'sok.reg');
        // Signing in by e-mail is no longer accepted
        $this->postJson('/api/signin', ['email' => 'x@school.test', 'password' => 'Secret123'])
            ->assertStatus(422)->assertJsonValidationErrors(['username']);
    }

    public function test_profile_username_must_be_unique(): void
    {
        User::factory()->create(['username' => 'taken']);
        $me = User::factory()->create(['username' => 'me']);
        \Laravel\Sanctum\Sanctum::actingAs($me);

        $this->putJson('/api/profile', ['name' => 'Me', 'username' => 'taken'])
            ->assertStatus(422)->assertJsonValidationErrors(['username']);
        $this->putJson('/api/profile', ['name' => 'Me', 'username' => 'me2'])
            ->assertOk()->assertJsonPath('user.username', 'me2');
    }

    public function test_user_can_set_and_remove_profile_photo(): void
    {
        $me = User::factory()->create(['username' => 'me']);
        \Laravel\Sanctum\Sanctum::actingAs($me);
        // 1x1 PNG
        $photo = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

        $this->putJson('/api/profile/avatar', ['avatar' => $photo])
            ->assertOk()->assertJsonPath('user.avatar', $photo);
        $this->assertSame($photo, $me->fresh()->avatar);

        // The photo comes back with the user on verify (used after a page reload)
        $this->getJson('/api/verify')->assertOk()->assertJsonPath('user.avatar', $photo);

        $this->deleteJson('/api/profile/avatar')
            ->assertOk()->assertJsonPath('user.avatar', null);
        $this->assertNull($me->fresh()->avatar);
    }

    public function test_profile_photo_must_be_a_small_image(): void
    {
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/profile/avatar', ['avatar' => 'data:text/html;base64,PGgxPmhpPC9oMT4='])
            ->assertStatus(422)->assertJsonValidationErrors(['avatar']);
        $this->putJson('/api/profile/avatar', ['avatar' => 'https://example.com/me.png'])
            ->assertStatus(422)->assertJsonValidationErrors(['avatar']);
        $this->putJson('/api/profile/avatar', ['avatar' => 'data:image/png;base64,' . str_repeat('A', 300000)])
            ->assertStatus(422)->assertJsonValidationErrors(['avatar']);
    }

    public function test_profile_photo_needs_sign_in(): void
    {
        $this->putJson('/api/profile/avatar', ['avatar' => 'data:image/png;base64,AAAA'])->assertUnauthorized();
    }

    public function test_user_accounts_have_no_email_column(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('users', 'username'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('users', 'email'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('users', 'email_verified_at'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('password_reset_tokens'));
    }
}
