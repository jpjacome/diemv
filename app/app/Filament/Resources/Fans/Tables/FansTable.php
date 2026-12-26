<?php

namespace App\Filament\Resources\Fans\Tables;

use App\Filament\Resources\VoiceMessages\VoiceMessageResource;
use App\Models\Fan;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FansTable
{
    private const DELETE_NOTE = 'Úsalo cuando alguien pide que borren sus datos (LOPDP): se eliminan su correo, su lugar y sus audios, con los archivos. No se puede deshacer.';

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('voiceMessages'))
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Todavía no hay nadie')
            ->emptyStateDescription('Aparecen aquí cuando dejan su correo en el mapa.')
            ->columns([
                TextColumn::make('email')
                    ->label('Correo')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Correo copiado')
                    ->weight('medium'),
                TextColumn::make('city_name')
                    ->label('Ciudad')
                    ->placeholder('Solo el país')
                    ->searchable(),
                TextColumn::make('country_code')
                    ->label('País')
                    ->formatStateUsing(fn (Fan $record): string => $record->countryName()),
                TextColumn::make('voice_messages_count')
                    ->label('Audios')
                    ->alignEnd()
                    ->sortable()
                    ->url(fn (Fan $record): ?string => $record->voice_messages_count > 0
                        ? VoiceMessageResource::getUrl('index', ['tab' => 'all', 'search' => $record->email])
                        : null),
                IconColumn::make('consent_news_at')
                    ->label('Noticias')
                    ->tooltip('Aceptó recibir noticias, acceso anticipado y el recetario')
                    ->boolean()
                    ->state(fn (Fan $record): bool => $record->consent_news_at !== null)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('utm_source')
                    ->label('Origen')
                    ->state(fn (Fan $record): string => $record->origin())
                    ->badge()
                    ->color('gray')
                    ->description(fn (Fan $record): ?string => $record->utm_campaign),
                TextColumn::make('created_at')
                    ->label('Se sumó')
                    ->since()
                    ->dateTimeTooltip('j M Y · H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('country_code')
                    ->label('País')
                    ->options(fn (): array => Fan::countryOptions())
                    ->searchable(),
                SelectFilter::make('utm_source')
                    ->label('Origen')
                    ->options(fn (): array => Fan::query()->whereNotNull('utm_source')->distinct()->orderBy('utm_source')->pluck('utm_source', 'utm_source')->all()),
                TernaryFilter::make('has_audio')
                    ->label('Con audio')
                    ->queries(
                        true: fn (Builder $query) => $query->has('voiceMessages'),
                        false: fn (Builder $query) => $query->doesntHave('voiceMessages'),
                    ),
                Filter::make('dates')
                    ->schema([
                        DatePicker::make('from')->label('Desde'),
                        DatePicker::make('until')->label('Hasta'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                Action::make('voices')
                    ->label('Audios')
                    ->icon(Heroicon::OutlinedMicrophone)
                    ->color('gray')
                    ->visible(fn (Fan $record): bool => $record->voice_messages_count > 0)
                    ->url(fn (Fan $record): string => VoiceMessageResource::getUrl('index', ['tab' => 'all', 'search' => $record->email])),
                DeleteAction::make()
                    ->label('Borrar datos')
                    ->modalHeading('¿Borrar los datos de esta persona?')
                    ->modalDescription(self::DELETE_NOTE),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Borrar datos')
                        ->modalDescription(self::DELETE_NOTE),
                ]),
            ]);
    }
}
