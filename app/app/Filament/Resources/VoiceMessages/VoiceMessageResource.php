<?php

namespace App\Filament\Resources\VoiceMessages;

use App\Enums\VoiceMessageStatus;
use App\Filament\Resources\Concerns\SentenceCaseLabels;
use App\Filament\Resources\VoiceMessages\Pages\ListVoiceMessages;
use App\Filament\Resources\VoiceMessages\Tables\VoiceMessagesTable;
use App\Models\VoiceMessage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * «Antes de irte…»: the audios fans send. Nothing plays on the public page until someone approves it here.
 */
class VoiceMessageResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = VoiceMessage::class;

    protected static ?string $slug = 'audios';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMicrophone;

    protected static string|UnitEnum|null $navigationGroup = 'Comunidad';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'audio';

    protected static ?string $pluralModelLabel = 'audios';

    public static function table(Table $table): Table
    {
        return VoiceMessagesTable::configure($table);
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = VoiceMessage::where('status', VoiceMessageStatus::Pending)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'Por revisar';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVoiceMessages::route('/'),
        ];
    }
}
