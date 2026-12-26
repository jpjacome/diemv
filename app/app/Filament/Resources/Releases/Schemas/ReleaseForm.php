<?php

namespace App\Filament\Resources\Releases\Schemas;

use App\Enums\ReleaseType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReleaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make()
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Título')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('type')
                            ->label('Tipo')
                            ->options(ReleaseType::class)
                            ->default(ReleaseType::Single)
                            ->required(),
                        DatePicker::make('released_on')
                            ->label('Fecha de salida')
                            ->native(false)
                            ->displayFormat('j M Y')
                            ->helperText('Vacía o en el futuro: la página dice «Pronto».'),
                        TextInput::make('spotify_url')
                            ->label('Spotify')
                            ->url()
                            ->prefixIcon('heroicon-o-link')
                            ->placeholder('https://open.spotify.com/track/…')
                            ->helperText('El enlace de la canción o del álbum: se reproduce en la página.'),
                        TextInput::make('youtube_url')
                            ->label('YouTube')
                            ->url()
                            ->prefixIcon('heroicon-o-link')
                            ->placeholder('https://www.youtube.com/watch?v=…')
                            ->helperText('El enlace del video: se reproduce en la página.'),
                    ]),
                Section::make()
                    ->columnSpan(1)
                    ->schema([
                        FileUpload::make('cover_path')
                            ->label('Portada')
                            ->image()
                            ->disk('public')
                            ->directory('releases')
                            ->imageAspectRatio('1:1')
                            ->maxSize(4096)
                            ->helperText('Cuadrada. Sin portada, la página muestra los tres huecos del ladrillo.'),
                        Toggle::make('is_published')
                            ->label('Se ve en la página')
                            ->default(true),
                    ]),
            ]);
    }
}
