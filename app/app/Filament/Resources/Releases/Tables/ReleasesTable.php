<?php

namespace App\Filament\Resources\Releases\Tables;

use App\Enums\ReleaseType;
use App\Models\Release;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReleasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->emptyStateHeading('Todavía no hay música')
            ->emptyStateDescription('Sube los mp3: suenan en el reproductor de la página (Released y Upcoming…) o en DIEM V Beats.')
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
                    ->label('Hueco')
                    ->badge(),
                TextColumn::make('audio')
                    ->label('Audio')
                    ->badge()
                    ->state(fn (Release $record): string => $record->audio_path ? 'Listo' : 'Falta el mp3')
                    ->color(fn (string $state): string => $state === 'Listo' ? 'success' : 'warning'),
                TextColumn::make('links')
                    ->label('Enlaces')
                    ->state(fn (Release $record): string => collect(['Spotify' => $record->spotify_url, 'YouTube' => $record->youtube_url])->filter()->keys()->join(' · ') ?: '—'),
                ToggleColumn::make('is_published')
                    ->label('En la página'),
            ])
            ->filters([
                SelectFilter::make('type')->label('Hueco')->options(ReleaseType::class),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
