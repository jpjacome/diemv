<?php

namespace App\Filament\Resources\Photos\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PhotoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                FileUpload::make('path')
                    ->label('Foto')
                    ->image()
                    ->disk('public')
                    ->directory('photos')
                    ->maxSize(6144)
                    ->required(),
                TextInput::make('alt')
                    ->label('Qué se ve')
                    ->helperText('Para quien no puede ver la foto y para Google. Ej.: «DIEM V en el estudio, Quito».')
                    ->required()
                    ->maxLength(255),
            ]);
    }
}
