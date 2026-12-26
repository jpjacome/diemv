<?php

namespace App\Filament\Resources\Fans\Pages;

use App\Filament\Resources\Fans\FanResource;
use App\Support\CsvExport;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * People sign up on the public page, so there is no create action. The export follows the table's filters and search.
 */
class ListFans extends ListRecords
{
    protected static string $resource = FanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Exportar CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn (): StreamedResponse => CsvExport::fans($this->getFilteredTableQuery())),
        ];
    }
}
