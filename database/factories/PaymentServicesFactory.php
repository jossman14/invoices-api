<?php

namespace Database\Factories;

use App\Models\Invoices;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentServicesFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoices_id' => Invoices::factory(),
            'payment' => fake()->sentence(3),
            'due_date' => fake()->dateTimeBetween('now', '+1 year')->format('Y-m-d'),
            'invoice_portion' => fake()->numberBetween(20, 100),
            'payment_amount' => fake()->numberBetween(1, 100) * 10_000,
        ];
    }
}
