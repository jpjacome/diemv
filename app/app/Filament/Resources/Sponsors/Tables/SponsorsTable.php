<?php

namespace App\Filament\Resources\Sponsors\Tables;

use App\Models\SiteEvent;
use App\Models\Sponsor;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SponsorsTable
{
    public static function configure(Table $table): Table
    {
        $currentId = Sponsor::current()?->id;

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'events as views_count' => fn (Builder $events) => $events->where('type', SiteEvent::SPONSOR_VIEW),
                'events as clicks_count' => fn (Builder $events) => $events->where('type', SiteEvent::SPONSOR_CLICK),
            ]))
            ->defaultSort('starts_at', 'desc')
            ->emptyStateHeading('Todavía no hay auspiciantes')
            ->emptyStateDescription('El cartel «Auspicia» aparece en la sección de mensajes anónimos cuando hay uno activo.')
            ->columns([
                ImageColumn::make('logo_path')
                    ->label('Logo')
                    ->disk('public')
                    ->imageHeight(36),
                TextColumn::make('name')
                    ->label('Marca')
                    ->weight('bold')
                    ->description(fn (Sponsor $record): ?string => $record->url ? parse_url($record->url, PHP_URL_HOST) : null)
                    ->searchable(),
                TextColumn::make('on_page')
                    ->label('Ahora')
                    ->badge()
                    ->state(fn (Sponsor $record): string => $record->id === $currentId ? 'En la página' : 'No sale')
                    ->color(fn (string $state): string => $state === 'En la página' ? 'success' : 'gray'),
                TextColumn::make('starts_at')
                    ->label('Fechas')
                    ->state(fn (Sponsor $record): string => ($record->starts_at?->translatedFormat('j M') ?? 'Siempre').' – '.($record->ends_at?->translatedFormat('j M Y') ?? 'sin fin')),
                TextColumn::make('views_count')
                    ->label('Lo vieron')
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('clicks_count')
                    ->label('Clics')
                    ->numeric()
                    ->alignEnd()
                    ->sortable()
                    ->description(fn (Sponsor $record): string => $record->views_count > 0
                        ? number_format($record->clicks_count / $record->views_count * 100, 1, ',', '.').' % de quienes lo vieron'
                        : ''),
                ToggleColumn::make('is_active')
                    ->label('Activo'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
