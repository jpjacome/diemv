<?php

namespace App\Filament\Resources\Releases;

use App\Filament\Resources\Concerns\SentenceCaseLabels;
use App\Filament\Resources\Releases\Pages\CreateRelease;
use App\Filament\Resources\Releases\Pages\EditRelease;
use App\Filament\Resources\Releases\Pages\ListReleases;
use App\Filament\Resources\Releases\Schemas\ReleaseForm;
use App\Filament\Resources\Releases\Tables\ReleasesTable;
use App\Models\Release;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * The tracks behind the brick's three holes: Released, Upcoming… and DIEM V Beats, each with its mp3.
 */
class ReleaseResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = Release::class;

    protected static ?string $slug = 'musica';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMusicalNote;

    protected static string|UnitEnum|null $navigationGroup = 'Contenido';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Música';

    protected static ?string $modelLabel = 'pista';

    protected static ?string $pluralModelLabel = 'música';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return ReleaseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReleasesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReleases::route('/'),
            'create' => CreateRelease::route('/crear'),
            'edit' => EditRelease::route('/{record}/editar'),
        ];
    }
}
