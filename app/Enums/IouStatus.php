<?php

namespace App\Enums;

enum IouStatus: string
{
    case PendingApproval = 'pending_approval';
    case Active = 'active';
    case PendingConfirmation = 'pending_confirmation';
    case Closed = 'closed';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::PendingApproval => 'Pending Approval',
            self::Active => 'Active',
            self::PendingConfirmation => 'Pending Confirmation',
            self::Closed => 'Closed',
            self::Declined => 'Declined',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::PendingApproval => 'amber',
            self::Active => 'sky',
            self::PendingConfirmation => 'purple',
            self::Closed => 'green',
            self::Declined => 'zinc',
        };
    }
}
