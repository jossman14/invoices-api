<?php

namespace Database\Factories;

use App\Models\Invoices;
use Illuminate\Database\Eloquent\Factories\Factory;

class WorkServicesFactory extends Factory
{
    public function definition(): array
    {
        $amount = fake()->numberBetween(1, 20);
        $unitPrice = fake()->numberBetween(1, 100) * 10_000;

        return [
            'invoices_id' => Invoices::factory(),
            'description' => fake()->sentence(),
            'amount' => $amount,
            'unit' => fake()->randomElement(['pcs', 'jam', 'hari']),
            'unit_price' => $unitPrice,
            'total' => $amount * $unitPrice,
        ];
    }
}
