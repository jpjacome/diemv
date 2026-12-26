<?php

namespace App\Filament\Resources\Concerns;

use Illuminate\Support\Str;

/**
 * Spanish titles capitalise only the first word ("Lista de espera", not Filament's "Lista De Espera").
 */
trait SentenceCaseLabels
{
    public static function getTitleCaseModelLabel(): string
    {
        return Str::ucfirst(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return Str::ucfirst(static::getPluralModelLabel());
    }
}
