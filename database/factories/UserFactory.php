<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Builds fixtures for a user account with role, activity and verification variants.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /** Return the default attributes for a user account with role, activity and verification variants. */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'email_changed_at' => null,
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::INTERN,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /** Clear the email verification timestamp. */
    public function unverified(): static
    {
        return $this->state(/** Clear the email verification timestamp. */ fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /** Clear the fixture's is_active flag. */
    public function inactive(): static
    {
        return $this->state(/** Clear the fixture's is_active flag. */ fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /** Set the account role to hr_admin. */
    public function hrAdmin(): static
    {
        return $this->state(/** Set the account role to hr_admin. */ fn (array $attributes) => [
            'role' => UserRole::HR_ADMIN,
        ]);
    }

    /** Set the account role to supervisor. */
    public function supervisor(): static
    {
        return $this->state(/** Set the account role to supervisor. */ fn (array $attributes) => [
            'role' => UserRole::SUPERVISOR,
        ]);
    }

    /** Set the account role to intern. */
    public function intern(): static
    {
        return $this->state(/** Set the account role to intern. */ fn (array $attributes) => [
            'role' => UserRole::INTERN,
        ]);
    }

    /** Set the account role to executive. */
    public function executive(): static
    {
        return $this->state(/** Set the account role to executive. */ fn (array $attributes) => [
            'role' => UserRole::EXECUTIVE,
        ]);
    }
}
