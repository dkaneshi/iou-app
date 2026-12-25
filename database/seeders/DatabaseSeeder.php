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

        $chloe = User::query()->firstOrCreate(
            ['email' => 'chloe@example.com'],
            [
                'name' => 'Chloe Diaz',
                'username' => 'chloe',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $groupTwo = collect([
            ['email' => 'dana@example.com', 'name' => 'Dana Kim', 'username' => 'dana'],
            ['email' => 'eli@example.com', 'name' => 'Eli Brooks', 'username' => 'eli'],
            ['email' => 'fiona@example.com', 'name' => 'Fiona Patel', 'username' => 'fiona'],
            ['email' => 'gabe@example.com', 'name' => 'Gabe Morales', 'username' => 'gabe'],
        ])->map(fn (array $attrs): User => User::query()->firstOrCreate(
            ['email' => $attrs['email']],
            [
                'name' => $attrs['name'],
                'username' => $attrs['username'],
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        ))->all();

        foreach ([[$alex, $ben, $chloe], $groupTwo] as $group) {
            for ($i = 0, $count = count($group); $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    Friendship::query()->firstOrCreate(
                        ['pair_key' => Friendship::pairKey($group[$i]->id, $group[$j]->id)],
                        [
                            'requester_id' => $group[$i]->id,
                            'addressee_id' => $group[$j]->id,
                            'status' => FriendshipStatus::Accepted,
                        ],
                    );
                }
            }
        }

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

        $groupTwoIds = array_map(fn (User $u): int => $u->id, $groupTwo);

        if (Iou::query()->whereIn('borrower_id', $groupTwoIds)->doesntExist()) {
            [$dana, $eli, $fiona, $gabe] = $groupTwo;

            Iou::create([
                'borrower_id' => $dana->id,
                'lender_id' => $eli->id,
                'amount_cents' => 3200,
                'currency' => 'USD',
                'description' => 'Pizza & drinks',
                'due_date' => today()->addDays(3),
                'status' => IouStatus::Active,
                'approved_at' => now()->subDays(2),
            ]);

            Iou::create([
                'borrower_id' => $eli->id,
                'lender_id' => $fiona->id,
                'amount_cents' => 4500,
                'currency' => 'USD',
                'description' => 'Concert tickets',
                'due_date' => today()->addDays(6),
                'status' => IouStatus::PendingApproval,
            ]);

            Iou::create([
                'borrower_id' => $fiona->id,
                'lender_id' => $gabe->id,
                'amount_cents' => 1950,
                'currency' => 'USD',
                'description' => 'Uber split',
                'due_date' => today()->addDays(1),
                'status' => IouStatus::PendingConfirmation,
                'approved_at' => now()->subDays(3),
                'paid_at' => now()->subHours(3),
            ]);

            Iou::create([
                'borrower_id' => $gabe->id,
                'lender_id' => $dana->id,
                'amount_cents' => 2800,
                'currency' => 'USD',
                'description' => 'Board game night snacks',
                'due_date' => today()->subDays(5),
                'status' => IouStatus::Closed,
                'approved_at' => now()->subDays(9),
                'paid_at' => now()->subDays(5),
                'closed_at' => now()->subDays(4),
            ]);
        }
    }
}
