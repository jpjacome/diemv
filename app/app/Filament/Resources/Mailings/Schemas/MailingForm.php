<?php

namespace App\Filament\Resources\Mailings\Schemas;

use App\Models\Mailing;
use App\Models\Setting;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class MailingForm
{
    /**
     * Starting points for the emails the proforma promises.
     *
     * @return array<string, array<string, string>>
     */
    public static function templates(): array
    {
        return [
            'song' => [
                'subject' => 'La canción ya salió · DIEM V',
                'heading' => 'La canción ya salió.',
                'body' => "La hicimos con sus voces: con lo que nos mandaron, desde todas las ciudades del mapa.\n\nGracias por ser parte de esto. Escúchala y compártela con alguien de tu ciudad.",
                'button_label' => 'Escúchala',
                'button_url' => (string) (Setting::get('song_url') ?: route('home').'#musica'),
            ],
            'recetario' => [
                'subject' => 'Tu recetario de curas para el desamor · DIEM V',
                'heading' => 'El recetario está listo.',
                'body' => "Lo prometido: el «Recetario de curas para el desamor», un compilado escrito con lo que nos mandaron.\n\nVa adjunto. Gracias por ser parte de esto.",
                'button_label' => 'Volver a la construcción',
                'button_url' => route('home'),
            ],
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->disabled(fn (?Mailing $record): bool => (bool) $record?->isSent())
            ->components([
                Section::make()
                    ->columnSpan(2)
                    ->schema([
                        Select::make('template')
                            ->label('Empezar desde')
                            ->options(['song' => 'La canción salió', 'recetario' => 'El recetario'])
                            ->placeholder('En blanco')
                            ->dehydrated(false)
                            ->live()
                            ->visibleOn('create')
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                foreach (self::templates()[$state] ?? [] as $field => $value) {
                                    $set($field, $value);
                                }
                            }),
                        TextInput::make('subject')
                            ->label('Asunto')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('heading')
                            ->label('Título dentro del correo')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('body')
                            ->label('Texto')
                            ->rows(8)
                            ->required()
                            ->helperText('Deja una línea en blanco entre párrafos.'),
                    ]),
                Section::make()
                    ->columnSpan(1)
                    ->schema([
                        TextInput::make('button_label')
                            ->label('Botón')
                            ->maxLength(60)
                            ->placeholder('Escúchala'),
                        TextInput::make('button_url')
                            ->label('Enlace del botón')
                            ->url()
                            ->requiredWith('button_label'),
                        FileUpload::make('attachment_path')
                            ->label('Adjunto')
                            ->disk('local')
                            ->directory('mailings')
                            ->visibility('private')
                            ->preserveFilenames()
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(15360)
                            ->helperText('Un PDF (el recetario, por ejemplo). Máx. 15 MB.'),
                    ]),
            ]);
    }
}
