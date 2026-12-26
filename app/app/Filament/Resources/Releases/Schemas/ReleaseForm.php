<?php

namespace App\Filament\Resources\Releases\Schemas;

use App\Enums\ReleaseType;
use App\Providers\AppServiceProvider;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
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
                        Select::make('type')
                            ->label('Dónde suena')
                            ->options(ReleaseType::class)
                            ->default(ReleaseType::Released)
                            ->live()
                            ->required()
                            ->helperText('Cada hueco del ladrillo. Los beats solo se escuchan con la contraseña (Ajustes).'),
                        TextInput::make('title')
                            ->label('Título')
                            ->required()
                            ->maxLength(255),
                        FileUpload::make('audio_path')
                            ->label('Audio (mp3)')
                            ->disk('local')
                            ->visibility('private')
                            ->directory('tracks')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/mp4', 'audio/x-m4a'])
                            ->maxSize(AppServiceProvider::MAX_UPLOAD_KB)
                            ->required()
                            ->columnSpanFull()
                            ->helperText('Máximo 40 MB. Para Upcoming…, sube solo el adelanto: se escucha completo lo que subas.'),
                        Toggle::make('show_title')
                            ->label('Mostrar el título')
                            ->helperText('Apagado, la página solo dice «Upcoming…» y «?».')
                            ->visible(fn (Get $get): bool => self::type($get) === ReleaseType::Upcoming)
                            ->columnSpanFull(),
                        TextInput::make('spotify_url')
                            ->label('Spotify')
                            ->url()
                            ->prefixIcon('heroicon-o-link')
                            ->placeholder('https://open.spotify.com/track/…')
                            ->helperText('Sale como enlace junto a la canción.')
                            ->visible(fn (Get $get): bool => self::type($get) !== ReleaseType::Beat),
                        TextInput::make('youtube_url')
                            ->label('YouTube')
                            ->url()
                            ->prefixIcon('heroicon-o-link')
                            ->placeholder('https://www.youtube.com/watch?v=…')
                            ->visible(fn (Get $get): bool => self::type($get) !== ReleaseType::Beat),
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
                            ->helperText('Cuadrada. Sin portada, el reproductor muestra el ladrillo.'),
                        Toggle::make('is_published')
                            ->label('Se ve en la página')
                            ->default(true),
                    ]),
            ]);
    }

    private static function type(Get $get): ?ReleaseType
    {
        $type = $get('type');

        return $type instanceof ReleaseType ? $type : ReleaseType::tryFrom((string) $type);
    }
}
