<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Which of the brick's three holes a track plays from (meeting 2026-12-21), in the order they're drawn.
 */
enum ReleaseType: string implements HasLabel
{
    case Released = 'released';
    case Upcoming = 'upcoming';
    case Beat = 'beat';

    public function getLabel(): string
    {
        return match ($this) {
            self::Released => 'Released',
            self::Upcoming => 'Upcoming…',
            self::Beat => 'DIEM V Beats',
        };
    }
}
