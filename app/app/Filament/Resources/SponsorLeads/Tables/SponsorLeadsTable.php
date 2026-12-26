<?php

namespace App\Filament\Resources\SponsorLeads\Tables;

use App\Models\SponsorLead;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class SponsorLeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Todavía nadie ha escrito')
            ->emptyStateDescription('Quien toca el espacio del auspiciante y deja su correo aparece aquí.')
            ->columns([
                TextColumn::make('email')
                    ->label('Email')
                    ->weight('bold')
                    ->copyable()
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Escribió')
                    ->dateTime('j M Y · H:i')
                    ->sortable(),
                ToggleColumn::make('contacted')
                    ->label('Ya le contestamos')
                    ->getStateUsing(fn (SponsorLead $record): bool => $record->contacted_at !== null)
                    ->updateStateUsing(fn (SponsorLead $record, bool $state) => $record->update(['contacted_at' => $state ? now() : null])),
            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }
}
