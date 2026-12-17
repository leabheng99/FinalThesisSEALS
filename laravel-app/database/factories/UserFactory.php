<?php

namespace Database\Factories;

use App\Models\Branch;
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
            // Every role except the Director works in one branch: default to the first branch
            'branch_id' => fn (array $attributes) => $this->defaultBranchFor($attributes['role_id']),
            'status' => 'ENABLED',
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user is an administrator.
     */
    public function admin(): static
    {
        return $this->role(Permissions::DIRECTOR);
    }

    /**
     * Give the user one of the built-in roles, optionally limited to a branch / linked to a teacher.
     */
    public function role(string $slug, ?int $branchId = null, ?int $teacherId = null): static
    {
        return $this->state(fn (array $attributes) => array_filter([
            'role_id' => Role::where('slug', $slug)->value('id'),
            'branch_id' => $branchId,
            'teacher_id' => $teacherId,
        ], fn ($value) => $value !== null));
    }

    /**
     * A branch-limited account that has not been assigned a branch (refused by the API).
     */
    public function withoutBranch(): static
    {
        return $this->state(fn (array $attributes) => ['branch_id' => null]);
    }

    private function defaultBranchFor(?int $roleId): ?int
    {
        if (Role::whereKey($roleId)->value('slug') === Permissions::DIRECTOR) {
            return null;
        }

        return Branch::query()->orderBy('id')->value('id') ?? Branch::create([
            'branch_code' => 'BR-DEFAULT', 'branch_name' => 'Default Branch', 'phone' => '012345678',
            'address' => 'Phnom Penh', 'status' => 'active',
        ])->id;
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
