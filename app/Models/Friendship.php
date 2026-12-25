<?php

namespace App\Models;

use App\Enums\FriendshipStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $requester_id
 * @property int $addressee_id
 * @property string $pair_key
 * @property FriendshipStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $requester
 * @property-read User $addressee
 */
#[Fillable(['requester_id', 'addressee_id', 'pair_key', 'status'])]
class Friendship extends Model
{
    protected static function booted(): void
    {
        static::saving(function (self $friendship): void {
            $friendship->pair_key = self::pairKey($friendship->requester_id, $friendship->addressee_id);
        });
    }

    public static function pairKey(int $userA, int $userB): string
    {
        return min($userA, $userB).':'.max($userA, $userB);
    }

    protected function casts(): array
    {
        return [
            'status' => FriendshipStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function addressee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'addressee_id');
    }
}
