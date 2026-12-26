<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->emptyStateHeading('Todavía no hay productos')
            ->emptyStateDescription('Aparecen en la página «Bottega», con su botón para pedirlos por WhatsApp.')
            ->columns([
                ImageColumn::make('photo_path')
                    ->label('Foto')
                    ->disk('public')
                    ->square()
                    ->imageSize(48),
                TextColumn::make('name')
                    ->label('Producto')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('price')
                    ->label('Precio')
                    ->state(fn (Product $record): string => $record->priceLabel()),
                ToggleColumn::make('is_published')
                    ->label('En la página'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
