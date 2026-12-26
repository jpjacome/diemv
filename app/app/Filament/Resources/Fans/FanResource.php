<?php

namespace App\Filament\Resources\Fans;

use App\Filament\Resources\Concerns\SentenceCaseLabels;
use App\Filament\Resources\Fans\Pages\ListFans;
use App\Filament\Resources\Fans\Tables\FansTable;
use App\Models\Fan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Everyone who left their email on the map: the community DIEM V owns, city by city.
 */
class FanResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = Fan::class;

    protected static ?string $slug = 'personas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Comunidad';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Personas';

    protected static ?string $modelLabel = 'persona';

    protected static ?string $pluralModelLabel = 'personas';

    protected static ?string $recordTitleAttribute = 'email';

    public static function table(Table $table): Table
    {
        return FansTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFans::route('/'),
        ];
    }
}
