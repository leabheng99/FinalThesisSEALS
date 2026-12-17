<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResetPasswordCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_is_reset_and_sessions_are_signed_out(): void
    {
        $user = User::factory()->admin()->create(['username' => 'admin', 'password' => 'Forgotten1']);
        $user->createToken('old');

        $this->artisan('app:reset-password', ['username' => 'admin'])
            ->expectsQuestion('New password (at least 8 characters, letters and numbers)', 'Brand1New')
            ->expectsQuestion('Repeat the new password', 'Brand1New')
            ->assertSuccessful();

        $this->assertSame(0, $user->tokens()->count());
        $this->postJson('/api/signin', ['username' => 'admin', 'password' => 'Brand1New'])->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'password_reset', 'auditable_id' => $user->id]);
    }

    public function test_mismatch_weak_password_and_unknown_user_change_nothing(): void
    {
        User::factory()->admin()->create(['username' => 'admin', 'password' => 'Original1']);

        $this->artisan('app:reset-password', ['username' => 'admin'])
            ->expectsQuestion('New password (at least 8 characters, letters and numbers)', 'Brand1New')
            ->expectsQuestion('Repeat the new password', 'Different1')
            ->assertFailed();
        $this->artisan('app:reset-password', ['username' => 'admin', '--password' => 'short'])->assertFailed();
        $this->artisan('app:reset-password', ['username' => 'nobody', '--password' => 'Brand1New'])->assertFailed();

        $this->postJson('/api/signin', ['username' => 'admin', 'password' => 'Original1'])->assertOk();
    }
}
