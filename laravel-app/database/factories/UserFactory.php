<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            // Staff (view only) by default; see admin() and role()
            'role_id' => fn () => Role::where('slug', Permissions::STAFF)->value('id'),
            'status' => 'ENABLED',
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user is an administrator.
     */
    public function admin(): static
    {
        return $this->role(Permissions::SUPER_ADMIN);
    }

    /**
     * Give the user one of the built-in roles, optionally limited to a branch / linked to a teacher.
     */
    public function role(string $slug, ?int $branchId = null, ?int $teacherId = null): static
    {
        return $this->state(fn (array $attributes) => [
            'role_id' => Role::where('slug', $slug)->value('id'),
            'branch_id' => $branchId,
            'teacher_id' => $teacherId,
        ]);
    }

    /**
     * Indicate that the user account is disabled.
     */
    public function disabled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'DISABLED',
        ]);
    }

}
