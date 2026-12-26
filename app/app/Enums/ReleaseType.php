<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * «el single y los EPs»: what kind of release it is.
 */
enum ReleaseType: string implements HasLabel
{
    case Single = 'single';
    case Ep = 'ep';

    public function getLabel(): string
    {
        return match ($this) {
            self::Single => 'Sencillo',
            self::Ep => 'EP',
        };
    }
}
