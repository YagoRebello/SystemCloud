<?php

namespace Database\Factories;

use App\Enums\CustomerStatus;
use App\Enums\GeocodeStatus;
use App\Enums\VisitStatus;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('####'),
            'legal_name' => fake()->company(),
            'trade_name' => fake()->company(),
            'cnpj' => null,
            'contact_name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'whatsapp' => null,
            'email' => fake()->safeEmail(),
            'zip_code' => fake()->postcode(),
            'state' => 'SP',
            'city' => fake()->city(),
            'neighborhood' => fake()->streetName(),
            'address' => fake()->streetAddress(),
            'number' => (string) fake()->buildingNumber(),
            'complement' => null,
            'region' => null,
            'notes' => null,
            'status' => CustomerStatus::Active,
            'visit_status' => VisitStatus::Pending,
            'latitude' => null,
            'longitude' => null,
            'geocode_status' => GeocodeStatus::Pending,
        ];
    }

    public function located(): static
    {
        return $this->state(fn () => [
            'latitude' => -23.5505 + fake()->randomFloat(4, -0.1, 0.1),
            'longitude' => -46.6333 + fake()->randomFloat(4, -0.1, 0.1),
            'geocode_status' => GeocodeStatus::Located,
        ]);
    }

    public function geocodePending(): static
    {
        return $this->state(fn () => [
            'latitude' => null,
            'longitude' => null,
            'geocode_status' => GeocodeStatus::Pending,
        ]);
    }
}