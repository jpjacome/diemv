<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make()
                    ->columnSpan(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('price')
                            ->label('Precio')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(99999)
                            ->prefix('$')
                            ->required(),
                        Textarea::make('description')
                            ->label('Descripción')
                            ->rows(4)
                            ->maxLength(1000),
                    ]),
                Section::make()
                    ->columnSpan(1)
                    ->schema([
                        FileUpload::make('photo_path')
                            ->label('Foto')
                            ->image()
                            ->disk('public')
                            ->directory('products')
                            ->maxSize(6144)
                            ->helperText('Vertical (4:5) se ve mejor.'),
                        Toggle::make('is_published')
                            ->label('Se ve en la página')
                            ->default(true),
                    ]),
            ]);
    }
}
