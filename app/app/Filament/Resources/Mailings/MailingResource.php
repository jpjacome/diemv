<?php

namespace App\Filament\Resources\Mailings;

use App\Filament\Resources\Concerns\SentenceCaseLabels;
use App\Filament\Resources\Mailings\Pages\CreateMailing;
use App\Filament\Resources\Mailings\Pages\EditMailing;
use App\Filament\Resources\Mailings\Pages\ListMailings;
use App\Filament\Resources\Mailings\Schemas\MailingForm;
use App\Filament\Resources\Mailings\Tables\MailingsTable;
use App\Models\Mailing;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Emails to the whole community: «la canción salió», the recetario, news. Written here, tested, then sent once.
 */
class MailingResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = Mailing::class;

    protected static ?string $slug = 'correos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Comunidad';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'correo';

    protected static ?string $pluralModelLabel = 'correos';

    protected static ?string $recordTitleAttribute = 'subject';

    public static function form(Schema $schema): Schema
    {
        return MailingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MailingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMailings::route('/'),
            'create' => CreateMailing::route('/crear'),
            'edit' => EditMailing::route('/{record}/editar'),
        ];
    }
}
