<?php

namespace Database\Factories;

use App\Enums\IouStatus;
use App\Models\Iou;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Iou>
 */
class IouFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'borrower_id' => User::factory(),
            'lender_id' => User::factory(),
            'amount_cents' => fake()->numberBetween(500, 15000),
            'currency' => 'USD',
            'description' => fake()->randomElement(['Lunch', 'Movie tickets', 'Coffee', 'Concert ticket', 'Groceries']),
            'due_date' => today()->addDays(7),
            'status' => IouStatus::Active,
            'approved_at' => now(),
        ];
    }

    public function pendingApproval(): static
    {
        return $this->state(fn () => [
            'status' => IouStatus::PendingApproval,
            'approved_at' => null,
        ]);
    }

    public function pendingConfirmation(): static
    {
        return $this->state(fn () => [
            'status' => IouStatus::PendingConfirmation,
            'paid_at' => now(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'status' => IouStatus::Closed,
            'paid_at' => now()->subHour(),
            'closed_at' => now(),
        ]);
    }
}
