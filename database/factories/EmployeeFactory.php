<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class EmployeeFactory extends Factory
{
    /**
     * The model being created by the factory.
     *
     * @var string
     */
    protected $model = User::class;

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
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password@123'),
            'remember_token' => Str::random(10),
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
            'employee_id' => fake()->unique()->numerify('EMP-###'),
            'mobile' => fake()->phoneNumber(),
            'address' => fake()->address(),
        ];
    }
}
