<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\City;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'UserFirstName' => fake()->firstName(),
            'UserSecondName' => null,
            'UserLastName' => fake()->lastName(),
            'UserPassword' => static::$password ??= Hash::make('Password123!'),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+35988#######'),
            'Adress_AddressID' => function (): int {
                $city = City::firstOrCreate(['CityName' => 'Sofia']);

                return Address::firstOrCreate([
                    'AddressName' => '1 Demo Blvd',
                    'City_CityID' => $city->CityID,
                ])->AddressID;
            },
            'IsAdmin' => false,
            'role' => User::ROLE_CUSTOMER,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Configure the user with the admin role.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'IsAdmin' => true,
            'role' => User::ROLE_ADMIN,
        ]);
    }

    /**
     * Configure the user with the manager role.
     */
    public function manager(): static
    {
        return $this->state(fn (array $attributes): array => [
            'IsAdmin' => false,
            'role' => User::ROLE_MANAGER,
        ]);
    }

    /**
     * Configure the user with the customer role.
     */
    public function customer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'IsAdmin' => false,
            'role' => User::ROLE_CUSTOMER,
        ]);
    }
}
