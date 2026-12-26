<?php

namespace App\Filament\Resources\VoiceMessages\Pages;

use App\Enums\VoiceMessageStatus;
use App\Filament\Resources\VoiceMessages\VoiceMessageResource;
use App\Models\VoiceMessage;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/**
 * Audios arrive from the public page, so there is no create action. Opens on «Por revisar».
 */
class ListVoiceMessages extends ListRecords
{
    protected static string $resource = VoiceMessageResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('Por revisar')
                ->badge(VoiceMessage::where('status', VoiceMessageStatus::Pending)->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', VoiceMessageStatus::Pending)),
            'approved' => Tab::make('Aprobados')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', VoiceMessageStatus::Approved)),
            'rejected' => Tab::make('Descartados')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', VoiceMessageStatus::Rejected)),
            'all' => Tab::make('Todos'),
        ];
    }
}
