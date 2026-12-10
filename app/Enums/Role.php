<?php

namespace App\Enums;

enum Role: string
{
    case OWNER = 'Owner';
    case APOTEKER = 'Apoteker';
    case STAFF = 'Staff';
    case KASIR = 'Kasir';

    /**
     * Daftar seluruh nilai peran yang valid.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
