<?php

namespace App\Enums;

enum Role: string
{
    case Landlord = 'landlord';
    case Caretaker = 'caretaker';
    case Tenant = 'tenant';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function home(): string
    {
        return match ($this) {
            self::Landlord => 'landlord.dashboard',
            self::Caretaker => 'caretaker.dashboard',
            self::Tenant => 'tenant.dashboard',
        };
    }
}
