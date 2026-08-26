<?php

namespace Database\Factories;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Admin>
 */
class AdminFactory extends Factory
{
    protected $model = Admin::class;

    public function definition(): array
    {
        $username = fake()->unique()->bothify('user_##??');

        return [
            'name' => fake()->name(),
            'username' => $username,
            'password' => 'Password1!',
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+88017########'),
            'photo' => null,
            'role' => Admin::ROLE_STAFF_MANAGER,
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => ['role' => Admin::ROLE_SUPER_ADMIN]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => Admin::ROLE_ADMIN]);
    }

    public function staffManager(): static
    {
        return $this->state(fn () => ['role' => Admin::ROLE_STAFF_MANAGER]);
    }
}
