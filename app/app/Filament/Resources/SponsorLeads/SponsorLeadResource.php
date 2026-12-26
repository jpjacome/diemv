<?php

namespace App\Filament\Resources\SponsorLeads;

use App\Filament\Resources\Concerns\SentenceCaseLabels;
use App\Filament\Resources\SponsorLeads\Pages\ListSponsorLeads;
use App\Filament\Resources\SponsorLeads\Tables\SponsorLeadsTable;
use App\Models\SponsorLead;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Who left their email on «¿Quieres auspiciar?», for the team to write back.
 */
class SponsorLeadResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = SponsorLead::class;

    protected static ?string $slug = 'quieren-auspiciar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelopeOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Comunidad';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Quieren auspiciar';

    protected static ?string $modelLabel = 'contacto';

    protected static ?string $pluralModelLabel = 'contactos para auspiciar';

    protected static ?string $recordTitleAttribute = 'email';

    public static function table(Table $table): Table
    {
        return SponsorLeadsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSponsorLeads::route('/'),
        ];
    }
}
