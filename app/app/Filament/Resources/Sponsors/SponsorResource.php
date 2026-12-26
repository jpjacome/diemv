<?php

namespace App\Filament\Resources\Sponsors;

use App\Filament\Resources\Concerns\SentenceCaseLabels;
use App\Filament\Resources\Sponsors\Pages\CreateSponsor;
use App\Filament\Resources\Sponsors\Pages\EditSponsor;
use App\Filament\Resources\Sponsors\Pages\ListSponsors;
use App\Filament\Resources\Sponsors\Schemas\SponsorForm;
use App\Filament\Resources\Sponsors\Tables\SponsorsTable;
use App\Models\Sponsor;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * «Auspiciantes»: the billboard in the messages scene, its dates, and how many saw it and clicked (for their report).
 */
class SponsorResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = Sponsor::class;

    protected static ?string $slug = 'auspiciantes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Contenido';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'auspiciante';

    protected static ?string $pluralModelLabel = 'auspiciantes';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return SponsorForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SponsorsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSponsors::route('/'),
            'create' => CreateSponsor::route('/crear'),
            'edit' => EditSponsor::route('/{record}/editar'),
        ];
    }
}
