<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use UnitEnum;

/**
 * What the team can change on the public page without a developer: where it opens, the countdown, the ranking, the
 * links (socials, tickets, the song), the contact email and the image link previews show.
 *
 * @property-read Schema $form
 */
class Settings extends Page
{
    protected string $view = 'filament.pages.settings';

    protected static ?string $slug = 'ajustes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?string $navigationLabel = 'Ajustes';

    protected static ?string $title = 'Ajustes';

    /** Where the page can open (Setting «start_on»), as the team reads them. */
    public const START_ON = [
        'inicio' => 'El mundo: «150 días · una ciudad · un show» y «¿A dónde llevamos esto?»',
        'mensajes' => '«¿Tienes la cura para el desamor?»: grabar y escuchar los mensajes',
    ];

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(Setting::values());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Portada')
                    ->icon(Heroicon::OutlinedHome)
                    ->description('Dónde se abre la página. Cuando salga el capítulo que pide la cura para el desamor, elige la segunda: la gente llega directo a grabar y a escuchar. El resto de la página no cambia.')
                    ->schema([
                        Radio::make('start_on')
                            ->label('La página se abre en')
                            ->options(self::START_ON)
                            ->required(),
                    ]),
                Section::make('Cuenta regresiva')
                    ->icon(Heroicon::OutlinedClock)
                    ->description('«150 días. Una ciudad. Un show.» cuenta hasta esta fecha. Hora de Quito.')
                    ->schema([
                        DateTimePicker::make('countdown_ends_at')
                            ->label('Termina el')
                            ->seconds(false)
                            // stored as Quito wall time, so no conversion from the panel's time zone
                            ->timezone('UTC')
                            ->native(false)
                            ->displayFormat('j M Y · H:i')
                            ->required()
                            ->live()
                            ->helperText(fn (?string $state): string => self::daysLeft($state)),
                    ]),
                Section::make('Ranking de ciudades')
                    ->icon(Heroicon::OutlinedTrophy)
                    ->description('La sección pública «¿A dónde nos vamos?». El equipo decidió lanzarla oculta y mostrarla más adelante.')
                    ->schema([
                        Toggle::make('ranking_visible')
                            ->label('Mostrar el ranking en la página'),
                    ]),
                Section::make('Redes')
                    ->icon(Heroicon::OutlinedLink)
                    ->description('La barra de la sección de mensajes, el pie de página y Google. Cada una aparece cuando tiene enlace.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('spotify_url')->label('Spotify')->url()->placeholder('https://open.spotify.com/artist/…'),
                        TextInput::make('youtube_url')->label('YouTube')->url()->placeholder('https://www.youtube.com/@…'),
                        TextInput::make('instagram_url')->label('Instagram')->url()->placeholder('https://www.instagram.com/…'),
                        TextInput::make('tiktok_url')->label('TikTok')->url()->placeholder('https://www.tiktok.com/@…'),
                    ]),
                Section::make('Entradas')
                    ->icon(Heroicon::OutlinedTicket)
                    ->description('Un botón en «Música» hacia la página que vende las entradas. Vacío: no aparece.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('tickets_url')->label('Enlace')->url()->placeholder('https://…'),
                        TextInput::make('tickets_label')->label('Texto del botón')->maxLength(40)->placeholder('Entradas'),
                    ]),
                Section::make('La canción')
                    ->icon(Heroicon::OutlinedMusicalNote)
                    ->description('La canción hecha con las voces. Al publicarla, «Música» lo anuncia. Para avisar a todos por correo, usa «Correos» → «La canción salió».')
                    ->columns(2)
                    ->schema([
                        Toggle::make('song_released')->label('Ya salió')->inline(false),
                        TextInput::make('song_url')->label('Enlace')->url()->requiredIf('song_released', true)->placeholder('https://open.spotify.com/…'),
                    ]),
                Section::make('DIEM V Beats')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->description('Las 6 letras o números que abren la lista de beats (dos por hueco del candado): los mismos para todos. Da igual mayúsculas o minúsculas. Si la cambias, quien ya había entrado tiene que escribir la nueva. Vacía: nadie puede entrar.')
                    ->schema([
                        TextInput::make('beats_password')
                            ->label('Contraseña')
                            ->regex('/^[A-Za-z0-9]{6}$/')
                            ->validationMessages(['regex' => 'Son 6 letras o números, sin espacios.'])
                            ->maxLength(6)
                            ->extraInputAttributes(['autocomplete' => 'off']),
                    ]),
                Section::make('Bottega')
                    ->icon(Heroicon::OutlinedShoppingBag)
                    ->description('«Compra ya» abre un chat con este número, con el producto ya escrito. Sirve cualquier WhatsApp. Vacío: el botón no aparece.')
                    ->schema([
                        TextInput::make('whatsapp_number')
                            ->label('WhatsApp')
                            ->tel()
                            ->maxLength(25)
                            ->placeholder('+593 99 999 9999'),
                    ]),
                Section::make('Contacto y compartir')
                    ->icon(Heroicon::OutlinedShare)
                    ->columns(2)
                    ->schema([
                        TextInput::make('contact_email')
                            ->label('Email de contacto')
                            ->email()
                            ->helperText('Sale en la página de privacidad, para quien pida ver o borrar sus datos.'),
                        FileUpload::make('share_image_path')
                            ->label('Imagen al compartir')
                            ->image()
                            ->disk('public')
                            ->directory('share')
                            ->imageAspectRatio('1200:630')
                            ->maxSize(4096)
                            ->helperText('1200 × 630. La que ven en WhatsApp, TikTok o X al pegar el enlace. Vacía: la de siempre.'),
                    ]),
            ]);
    }

    public function save(): void
    {
        $values = $this->form->getState();

        $values['countdown_ends_at'] = Carbon::parse($values['countdown_ends_at'])->format('Y-m-d H:i:s');
        $values['ranking_visible'] = (bool) $values['ranking_visible'];
        $values['song_released'] = (bool) $values['song_released'];
        foreach (['spotify_url', 'youtube_url', 'instagram_url', 'tiktok_url', 'tickets_url', 'tickets_label', 'song_url', 'beats_password', 'whatsapp_number', 'contact_email', 'share_image_path'] as $key) {
            $values[$key] = trim((string) ($values[$key] ?? ''));
        }

        Setting::put(collect($values)->only(array_keys(Setting::DEFAULTS))->except('texts')->all());

        Notification::make()->success()->title('Ajustes guardados')->body('La página ya muestra los cambios.')->send();
    }

    /**
     * «Faltan 150 días» under the date, so the team sees what the hero will say.
     */
    private static function daysLeft(?string $endsAt): string
    {
        if (blank($endsAt)) {
            return '';
        }

        $days = (int) floor(now(Setting::TIMEZONE)->diffInDays(Carbon::parse($endsAt, Setting::TIMEZONE), false));

        return match (true) {
            $days > 1 => "Hoy la página dice: quedan {$days} días.",
            $days === 1 => 'Hoy la página dice: queda 1 día.',
            default => 'Esta fecha ya pasó: la cuenta regresiva está en cero.',
        };
    }
}
