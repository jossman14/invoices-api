<?php

namespace Database\Factories;

use App\Models\Invoices;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoiceStatusFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoices_id' => Invoices::factory(),
            'paid' => fake()->numberBetween(0, 50) * 10_000,
            'unpaid' => fake()->numberBetween(0, 50) * 10_000,
            'payment_method' => fake()->numberBetween(0, 1),
            'status' => fake()->numberBetween(0, 3),
        ];
    }
}
