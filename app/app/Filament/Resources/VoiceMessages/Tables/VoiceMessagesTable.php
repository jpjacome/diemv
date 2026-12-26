<?php

namespace App\Filament\Resources\VoiceMessages\Tables;

use App\Enums\VoiceMessageStatus;
use App\Mail\VoiceUsedInShow;
use App\Models\Fan;
use App\Models\VoiceMessage;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Mail;

class VoiceMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['fan', 'reviewer']))
            ->defaultSort('created_at', 'desc')
            ->poll('60s')
            ->emptyStateHeading('No hay audios aquí')
            ->emptyStateDescription('Los audios llegan desde el pop-up «Antes de irte…» de la página.')
            ->columns([
                ViewColumn::make('player')
                    ->label('Escuchar')
                    ->view('filament.tables.columns.voice-player'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->description(fn (VoiceMessage $record): ?string => $record->isUsedInShow() ? 'En el show ★' : null),
                TextColumn::make('fan.email')
                    ->label('De')
                    ->state(fn (VoiceMessage $record): string => $record->fan->placeLabel())
                    ->description(fn (VoiceMessage $record): string => $record->fan->email)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                        'fan',
                        fn (Builder $fan) => $fan->where(fn (Builder $match) => $match->where('email', 'like', "%{$search}%")->orWhere('city_name', 'like', "%{$search}%")),
                    )),
                TextColumn::make('duration')
                    ->label('Duración')
                    ->formatStateUsing(fn (?float $state): string => self::duration($state))
                    ->alignEnd(),
                TextColumn::make('plays')
                    ->label('Escuchas')
                    ->numeric()
                    ->alignEnd()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Llegó')
                    ->since()
                    ->dateTimeTooltip('j M Y · H:i')
                    ->sortable(),
                TextColumn::make('reviewer.name')
                    ->label('Revisado por')
                    ->description(fn (VoiceMessage $record): ?string => $record->reviewed_at?->diffForHumans())
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('country')
                    ->label('País')
                    ->options(fn (): array => Fan::countryOptions())
                    ->searchable()
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, string $iso2) => $query->whereHas('fan', fn (Builder $fan) => $fan->where('country_code', $iso2)),
                    )),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Aprobar')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('primary')
                    ->button()
                    ->visible(fn (VoiceMessage $record): bool => $record->status !== VoiceMessageStatus::Approved)
                    ->action(fn (VoiceMessage $record) => self::review(collect([$record]), VoiceMessageStatus::Approved)),
                ActionGroup::make([
                    Action::make('reject')
                        ->label('Descartar')
                        ->icon(Heroicon::OutlinedXMark)
                        ->color('gray')
                        ->visible(fn (VoiceMessage $record): bool => $record->status !== VoiceMessageStatus::Rejected)
                        ->action(fn (VoiceMessage $record) => self::review(collect([$record]), VoiceMessageStatus::Rejected)),
                    Action::make('backToPending')
                        ->label('Volver a revisar')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('gray')
                        ->visible(fn (VoiceMessage $record): bool => $record->status !== VoiceMessageStatus::Pending)
                        ->action(fn (VoiceMessage $record) => self::review(collect([$record]), VoiceMessageStatus::Pending)),
                    Action::make('usedInShow')
                        ->label('Usada en el show')
                        ->icon(Heroicon::OutlinedStar)
                        ->color('primary')
                        ->visible(fn (VoiceMessage $record): bool => $record->isApproved() && ! $record->isUsedInShow())
                        ->requiresConfirmation()
                        ->modalHeading('¿Usaron esta voz en el show?')
                        ->modalDescription(fn (VoiceMessage $record): string => "Le avisamos por correo a {$record->fan->email}: «Tu voz está en el show». Se envía una sola vez.")
                        ->modalSubmitActionLabel('Sí, avisarle')
                        ->action(fn (VoiceMessage $record) => self::markUsedInShow($record)),
                    Action::make('download')
                        ->label('Descargar')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->color('gray')
                        ->url(fn (VoiceMessage $record): string => route('admin.voices.file', [$record, 'descargar' => 1])),
                    DeleteAction::make()
                        ->label('Eliminar')
                        ->modalDescription('Se borra el audio y su archivo. No se puede deshacer.'),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approveSelected')
                        ->label('Aprobar')
                        ->icon(Heroicon::OutlinedCheck)
                        ->color('primary')
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => self::review($records, VoiceMessageStatus::Approved)),
                    BulkAction::make('rejectSelected')
                        ->label('Descartar')
                        ->icon(Heroicon::OutlinedXMark)
                        ->color('gray')
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => self::review($records, VoiceMessageStatus::Rejected)),
                    DeleteBulkAction::make()
                        ->label('Eliminar')
                        ->modalDescription('Se borran los audios y sus archivos. No se puede deshacer.'),
                ]),
            ]);
    }

    /**
     * «0:07»
     */
    public static function duration(?float $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }

        $rounded = (int) round($seconds);

        return intdiv($rounded, 60).':'.str_pad((string) ($rounded % 60), 2, '0', STR_PAD_LEFT);
    }

    /**
     * «Si la usamos, te avisamos por correo»: mark it and tell them, once.
     */
    public static function markUsedInShow(VoiceMessage $voice): void
    {
        $voice->update(['used_in_show_at' => now()]);
        Mail::to($voice->fan->email)->queue(new VoiceUsedInShow($voice));

        Notification::make()->success()->title('Marcada como usada en el show')->body('Le llega el correo «Tu voz está en el show».')->send();
    }

    /**
     * @param  iterable<VoiceMessage>  $voices
     */
    private static function review(iterable $voices, VoiceMessageStatus $status): void
    {
        $count = 0;

        foreach ($voices as $voice) {
            $voice->review($status, auth()->user());
            $count++;
        }

        $title = match ($status) {
            VoiceMessageStatus::Approved => $count === 1 ? 'Audio aprobado: ya suena en la página' : "{$count} audios aprobados",
            VoiceMessageStatus::Rejected => $count === 1 ? 'Audio descartado' : "{$count} audios descartados",
            VoiceMessageStatus::Pending => 'Audio de vuelta en «Por revisar»',
        };

        Notification::make()->success()->title($title)->send();
    }
}
