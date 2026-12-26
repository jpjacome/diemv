<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\SiteCopy;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Every text on the public page, by section (proforma: «todos los textos de cada sección, incluida la pregunta del
 * audio»). A field left blank goes back to the original text.
 *
 * @property-read Schema $form
 */
class Texts extends Page
{
    protected string $view = 'filament.pages.settings';

    protected static ?string $slug = 'textos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static string|UnitEnum|null $navigationGroup = 'Contenido';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Textos';

    protected static ?string $title = 'Textos de la página';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(collect(SiteCopy::all())->mapWithKeys(fn (string $text, string $key): array => [self::field($key) => $text])->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components(collect(SiteCopy::SECTIONS)->map(fn (array $fields, string $section): Section => Section::make($section)
                ->collapsible()
                ->columns(2)
                ->schema(collect($fields)->map(function (array $field, string $key) {
                    [$label, $default, $rows] = $field;
                    $input = $rows > 1
                        ? Textarea::make(self::field($key))->rows($rows)->columnSpanFull()
                        : TextInput::make(self::field($key))->maxLength(255);

                    return $input->label($label)->placeholder($default);
                })->values()->all()))
                ->values()
                ->all());
    }

    public function save(): void
    {
        $defaults = SiteCopy::defaults();
        $texts = collect($this->form->getState())
            ->mapWithKeys(fn (?string $text, string $field): array => [str_replace('__', '.', $field) => trim((string) $text)])
            // only what differs from the original is stored, so later copy fixes still reach untouched fields
            ->filter(fn (string $text, string $key): bool => $text !== '' && $text !== ($defaults[$key] ?? null))
            ->all();

        Setting::put(['texts' => $texts]);
        $this->mount();

        Notification::make()->success()->title('Textos guardados')->body('La página ya los muestra.')->send();
    }

    /** Form field names can't have dots (they'd nest). */
    private static function field(string $key): string
    {
        return str_replace('.', '__', $key);
    }
}
