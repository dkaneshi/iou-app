<?php

namespace Database\Seeders;

use App\Enums\FriendshipStatus;
use App\Enums\IouStatus;
use App\Models\Friendship;
use App\Models\Iou;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $alex = User::query()->firstOrCreate(
            ['email' => 'alex@example.com'],
            [
                'name' => 'Alex Rivera',
                'username' => 'alex',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $ben = User::query()->firstOrCreate(
            ['email' => 'ben@example.com'],
            [
                'name' => 'Ben Carter',
                'username' => 'ben',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        Friendship::query()->firstOrCreate(
            ['requester_id' => $alex->id, 'addressee_id' => $ben->id],
            ['status' => FriendshipStatus::Accepted],
        );

        if (Iou::query()->doesntExist()) {
            // Active IOU due soon (Alex owes Ben)
            Iou::create([
                'borrower_id' => $alex->id,
                'lender_id' => $ben->id,
                'amount_cents' => 2450,
                'currency' => 'USD',
                'description' => 'Lunch tacos',
                'due_date' => today()->addDays(2),
                'status' => IouStatus::Active,
                'approved_at' => now()->subDays(3),
            ]);

            // Overdue IOU (Alex owes Ben)
            Iou::create([
                'borrower_id' => $alex->id,
                'lender_id' => $ben->id,
                'amount_cents' => 1800,
                'currency' => 'USD',
                'description' => 'Movie tickets',
                'due_date' => today()->subDays(2),
                'status' => IouStatus::Active,
                'approved_at' => now()->subWeek(),
            ]);

            // Pending approval IOU (Ben owes Alex)
            Iou::create([
                'borrower_id' => $ben->id,
                'lender_id' => $alex->id,
                'amount_cents' => 1200,
                'currency' => 'USD',
                'description' => 'Coffee & pastries',
                'due_date' => today()->addDays(5),
                'status' => IouStatus::PendingApproval,
            ]);

            // Pending confirmation IOU (Ben marked paid, waiting for Alex to confirm)
            Iou::create([
                'borrower_id' => $ben->id,
                'lender_id' => $alex->id,
                'amount_cents' => 3500,
                'currency' => 'USD',
                'description' => 'Concert parking split',
                'due_date' => today()->addDays(1),
                'status' => IouStatus::PendingConfirmation,
                'approved_at' => now()->subDays(4),
                'paid_at' => now()->subHours(2),
            ]);

            // Closed IOU in history
            Iou::create([
                'borrower_id' => $alex->id,
                'lender_id' => $ben->id,
                'amount_cents' => 4200,
                'currency' => 'USD',
                'description' => 'Bowling night',
                'due_date' => today()->subDays(10),
                'status' => IouStatus::Closed,
                'approved_at' => now()->subDays(15),
                'paid_at' => now()->subDays(11),
                'closed_at' => now()->subDays(10),
            ]);
        }
    }
}
