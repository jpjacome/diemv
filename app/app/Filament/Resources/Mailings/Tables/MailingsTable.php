<?php

namespace App\Filament\Resources\Mailings\Tables;

use App\Mail\CommunityMail;
use App\Models\Fan;
use App\Models\Mailing;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Mail;

class MailingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Todavía no hay correos')
            ->emptyStateDescription('Escribe uno («La canción salió», el recetario…), mándate una prueba y envíalo a la comunidad.')
            ->columns([
                TextColumn::make('subject')
                    ->label('Asunto')
                    ->weight('bold')
                    ->description(fn (Mailing $record): string => $record->heading)
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->state(fn (Mailing $record): string => $record->isSent() ? 'Enviado' : 'Borrador')
                    ->color(fn (string $state): string => $state === 'Enviado' ? 'success' : 'gray'),
                TextColumn::make('recipients')
                    ->label('Personas')
                    ->numeric()
                    ->alignEnd()
                    ->state(fn (Mailing $record): string => $record->isSent()
                        ? number_format($record->recipients, 0, ',', '.')
                        : number_format(Mailing::audience()->count(), 0, ',', '.').' (si lo envías hoy)'),
                TextColumn::make('sent_at')
                    ->label('Enviado')
                    ->since()
                    ->dateTimeTooltip('j M Y · H:i')
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('test')
                    ->label('Enviarme una prueba')
                    ->icon(Heroicon::OutlinedBeaker)
                    ->color('gray')
                    ->action(function (Mailing $record): void {
                        $email = auth()->user()->email;
                        Mail::to($email)->sendNow(new CommunityMail($record, new Fan(['email' => $email])));
                        Notification::make()->success()->title('Prueba enviada')->body("Revisa {$email}.")->send();
                    }),
                Action::make('send')
                    ->label('Enviar a la comunidad')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color('primary')
                    ->hidden(fn (Mailing $record): bool => $record->isSent())
                    ->requiresConfirmation()
                    ->modalHeading('¿Enviar este correo?')
                    ->modalDescription(fn (): string => 'Le llega a '.number_format(Mailing::audience()->count(), 0, ',', '.').' personas que aceptaron recibir noticias. Se envía una sola vez y no se puede deshacer.')
                    ->modalSubmitActionLabel('Sí, enviar')
                    ->action(function (Mailing $record): void {
                        $count = $record->send(auth()->user());
                        Notification::make()->success()->title('Enviando')->body(number_format($count, 0, ',', '.').' correos en camino.')->send();
                    }),
                EditAction::make()
                    ->hidden(fn (Mailing $record): bool => $record->isSent()),
                DeleteAction::make()
                    ->hidden(fn (Mailing $record): bool => $record->isSent()),
            ]);
    }
}
