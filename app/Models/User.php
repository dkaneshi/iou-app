<?php

namespace App\Models;

use App\Enums\FriendshipStatus;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string|null $username
 * @property string $email
 * @property string|null $avatar
 * @property string|null $google_id
 * @property Carbon|null $email_verified_at
 * @property string|null $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'username', 'email', 'avatar', 'google_id', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the user's initials.
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /**
     * @return HasMany<Iou, $this>
     */
    public function borrowedIous(): HasMany
    {
        return $this->hasMany(Iou::class, 'borrower_id');
    }

    /**
     * @return HasMany<Iou, $this>
     */
    public function lentIous(): HasMany
    {
        return $this->hasMany(Iou::class, 'lender_id');
    }

    /**
     * @return HasMany<Friendship, $this>
     */
    public function sentFriendRequests(): HasMany
    {
        return $this->hasMany(Friendship::class, 'requester_id');
    }

    /**
     * @return HasMany<Friendship, $this>
     */
    public function receivedFriendRequests(): HasMany
    {
        return $this->hasMany(Friendship::class, 'addressee_id');
    }

    /**
     * Get all accepted friends of this user.
     *
     * @return Collection<int, User>
     */
    public function friends(): Collection
    {
        $friendIds = Friendship::query()
            ->where('status', FriendshipStatus::Accepted)
            ->where(function ($query): void {
                $query->where('requester_id', $this->id)
                    ->orWhere('addressee_id', $this->id);
            })
            ->get()
            ->map(fn (Friendship $f): int => $f->requester_id === $this->id ? $f->addressee_id : $f->requester_id)
            ->all();

        return static::query()->whereIn('id', $friendIds)->orderBy('name')->get();
    }

    public function friendshipWith(self|int $other): ?Friendship
    {
        $otherId = $other instanceof self ? $other->id : $other;

        return Friendship::query()
            ->where('pair_key', Friendship::pairKey($this->id, $otherId))
            ->first();
    }

    public function isFriendsWith(self|int $other): bool
    {
        $friendship = $this->friendshipWith($other);

        return $friendship !== null && $friendship->status === FriendshipStatus::Accepted;
    }
}
