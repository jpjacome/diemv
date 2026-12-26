<?php

namespace App\Filament\Resources\Sponsors\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SponsorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('La marca')
                    ->columnSpan(1)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('url')
                            ->label('Enlace')
                            ->url()
                            ->placeholder('https://…')
                            ->helperText('A dónde lleva el cartel. Contamos cada clic.'),
                        FileUpload::make('logo_path')
                            ->label('Logo')
                            ->image()
                            ->disk('public')
                            ->directory('sponsors')
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])
                            ->maxSize(2048)
                            ->required()
                            ->helperText('PNG o SVG con fondo transparente se ve mejor.'),
                        FileUpload::make('cat_path')
                            ->label('Su gato')
                            ->image()
                            ->disk('public')
                            ->directory('sponsors')
                            ->maxSize(2048)
                            ->helperText('El gato con algo de la marca (ej.: su gorra). Se para sobre el cartel. PNG transparente.'),
                    ]),
                Section::make('Cuándo')
                    ->columnSpan(1)
                    ->description('Sale en la página mientras esté activo y dentro de las fechas. Si hay varios, el que empezó último.')
                    ->schema([
                        DateTimePicker::make('starts_at')
                            ->label('Desde')
                            ->seconds(false)
                            ->native(false)
                            ->displayFormat('j M Y · H:i'),
                        DateTimePicker::make('ends_at')
                            ->label('Hasta')
                            ->seconds(false)
                            ->native(false)
                            ->displayFormat('j M Y · H:i')
                            ->afterOrEqual('starts_at'),
                        Toggle::make('is_active')
                            ->label('Activo')
                            ->default(true),
                    ]),
            ]);
    }
}
