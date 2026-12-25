<?php

namespace App\Models;

use App\Enums\IouStatus;
use Database\Factories\IouFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $borrower_id
 * @property int $lender_id
 * @property int $amount_cents
 * @property string $currency
 * @property string $description
 * @property Carbon $due_date
 * @property IouStatus $status
 * @property string|null $dispute_note
 * @property Carbon|null $approved_at
 * @property Carbon|null $paid_at
 * @property Carbon|null $closed_at
 * @property Carbon|null $reminded_approaching_at
 * @property Carbon|null $reminded_due_at
 * @property Carbon|null $reminded_overdue_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $borrower
 * @property-read User $lender
 */
#[Fillable([
    'borrower_id',
    'lender_id',
    'amount_cents',
    'currency',
    'description',
    'due_date',
    'status',
    'dispute_note',
    'approved_at',
    'paid_at',
    'closed_at',
    'reminded_approaching_at',
    'reminded_due_at',
    'reminded_overdue_at',
])]
class Iou extends Model
{
    /** @use HasFactory<IouFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'due_date' => 'date',
            'status' => IouStatus::class,
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
            'closed_at' => 'datetime',
            'reminded_approaching_at' => 'datetime',
            'reminded_due_at' => 'datetime',
            'reminded_overdue_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function lender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lender_id');
    }

    public function formattedAmount(): string
    {
        return self::formatCents($this->amount_cents, $this->currency);
    }

    public static function formatCents(int $amountCents, string $currency = 'USD'): string
    {
        $symbol = match ($currency) {
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'JPY' => '¥',
            default => $currency.' ',
        };

        $decimals = $currency === 'JPY' ? 0 : 2;

        return $symbol.number_format($amountCents / 100, $decimals);
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, [IouStatus::Active, IouStatus::PendingConfirmation], true)
            && $this->due_date->isBefore(today());
    }

    public function isApproachingDue(): bool
    {
        return $this->status === IouStatus::Active
            && ! $this->isOverdue()
            && $this->due_date->lte(today()->addDays(3));
    }
}
