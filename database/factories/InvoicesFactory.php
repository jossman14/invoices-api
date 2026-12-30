<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class InvoicesFactory extends Factory
{
    public function definition(): array
    {
        $date = fake()->dateTimeBetween('-1 year');

        return [
            'customer' => fake()->name(),
            'address' => fake()->address(),
            'invoice_number' => fake()->unique()->numerify('INV-######'),
            'date' => $date->format('Y-m-d'),
            'expire_date' => (clone $date)->modify('+30 days')->format('Y-m-d'),
            'note' => fake()->sentence(),
            'signature' => '',
        ];
    }
}
