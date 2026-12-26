<?php

namespace App\Filament\Resources\Releases\Tables;

use App\Models\Release;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ReleasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->emptyStateHeading('Todavía no hay música')
            ->emptyStateDescription('El sencillo y los EPs aparecen en la sección «Música» de la página.')
            ->columns([
                ImageColumn::make('cover_path')
                    ->label('Portada')
                    ->disk('public')
                    ->square()
                    ->imageSize(48),
                TextColumn::make('title')
                    ->label('Título')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge(),
                TextColumn::make('released_on')
                    ->label('Sale')
                    ->state(fn (Release $record): string => $record->isUpcoming() ? 'Pronto' : $record->released_on->translatedFormat('j M Y')),
                TextColumn::make('links')
                    ->label('Enlaces')
                    ->state(fn (Release $record): string => collect(['Spotify' => $record->spotify_url, 'YouTube' => $record->youtube_url])->filter()->keys()->join(' · ') ?: '—'),
                ToggleColumn::make('is_published')
                    ->label('En la página'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
