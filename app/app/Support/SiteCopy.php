<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Every text on the public page that the team can change from the admin («Textos»), with the copy agreed so far as
 * the default. Stored together under the `texts` setting; a blank field falls back to the default.
 */
class SiteCopy
{
    /**
     * The fields, by section of the page: key => [label, default, rows (1 = one line)].
     *
     * @var array<string, array<string, array{0: string, 1: string, 2: int}>>
     */
    public const SECTIONS = [
        'El mundo: arriba' => [
            'hero.kicker' => ['Arriba de la línea', 'Construcción', 1],
            'hero.line2' => ['La línea sobre el mundo, después de «N días»', 'una ciudad', 1],
            'hero.line3' => ['La línea sobre el mundo, al final', 'un show', 1],
        ],
        'El mundo: abajo' => [
            'map.title' => ['Título (lo más grande)', '¿A dónde llevamos esto?', 1],
            'map.lead' => ['Texto', 'Dinos desde qué ciudad nos escuchas y súmala al mapa.', 2],
            'map.go' => ['Botón de la ciudad', 'Llévalo a mi ciudad', 1],
            'map.question' => ['Pregunta del email ({ciudad} se reemplaza)', '¿Quieres ser de los primeros en enterarte si llevamos el show a {ciudad}?', 2],
            'map.promise' => ['Lo que reciben', 'Noticias del show y acceso anticipado si llegamos a tu ciudad. Además te enviamos el «Recetario de curas para el desamor».', 3],
            'map.button' => ['Botón del email', 'Quiero estar ahí', 1],
            'map.consent' => ['Casilla de datos', 'Acepto el tratamiento de mis datos y recibir noticias, acceso anticipado y el recetario.', 2],
        ],
        'El audio (la sección de mensajes y el pop-up)' => [
            'audio.kicker' => ['Arriba del título', 'Antes de irte…', 1],
            'audio.title' => ['Título', '¿Tienes la cura para el desamor?', 1],
            'audio.prompt' => ['La pregunta (lo que tienen que decir)', 'Un consejo, una historia, una frase o algo que te hubiera gustado escuchar cuando te rompieron el corazón.', 3],
            'audio.show' => ['Debajo de la pregunta', 'Tu voz podría ser parte de nuestro show.', 1],
            'audio.record' => ['Título de la grabación', 'Graba tu respuesta', 1],
            'audio.hint' => ['Junto al título de la grabación', '30 segundos son suficientes.', 1],
            'audio.upload' => ['Enlace para subir un archivo', 'También puedes subir un audio', 1],
            'audio.later' => ['Para cerrar sin enviar', 'Quizás en otro momento', 1],
            'audio.consent' => ['Casilla de la voz', 'Autorizo que mi voz se use en el show. Si la usamos, te avisamos por correo.', 2],
            'audio.done_title' => ['Al terminar: título', 'Ahora eres parte de esto.', 1],
            'audio.done_text' => ['Al terminar: texto', 'Tu audio ya forma parte de los que consideraremos para el show.', 2],
        ],
        'Mensajes anónimos' => [
            'messages.player' => ['Debajo del reproductor', 'Escucha los mensajes anónimos', 1],
            'messages.sign' => ['El cartel de los gatos', 'Shh', 1],
        ],
        'Música' => [
            'music.title' => ['Título', 'Música', 1],
            'music.song' => ['Cuando sale la canción', 'La canción que hicimos con sus voces ya salió.', 2],
        ],
        'DIEM V Beats' => [
            'beats.title' => ['Título', 'DIEM V Beats', 1],
            'beats.prompt' => ['Con el candado cerrado', 'Escribe la contraseña', 1],
        ],
        'Bottega' => [
            'bottega.title' => ['Título', 'Bottega by DIEM V', 1],
            'bottega.bubble' => ['El mensaje del botón flotante', 'Bottega by DIEM V está a pocos kilómetros de ti', 2],
            'bottega.buy' => ['Botón de cada producto', 'Compra ya', 1],
        ],
        'Auspicio' => [
            'sponsor.title' => ['Título', '¿Quieres auspiciar?', 1],
            'sponsor.text' => ['Texto', 'Déjanos tu correo, nos pondremos en contacto.', 2],
        ],
        'About' => [
            'about.title' => ['Título', 'About', 1],
            'about.body' => ['Texto (deja una línea en blanco entre párrafos)', "DIEM V es productor, músico y artista independiente de Quito.\n\n«Construcción» es el concepto detrás de su show en vivo y de los dos EPs que llegan en 2027. Lo estamos contando como un reality, en redes, mientras pasa.", 6],
        ],
        'Compartir y buscadores' => [
            'seo.description' => ['Descripción (Google y redes; {dias} se reemplaza)', 'DIEM V · Construcción: {dias} días, una ciudad, un show. ¿A dónde llevamos esto?', 2],
            'share.text' => ['Texto al compartir ({ciudad} se reemplaza)', 'Estoy en el mapa de DIEM V. Hagamos que el show llegue a {ciudad}.', 2],
        ],
    ];

    /**
     * Every key with its current text (the team's, or the default).
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        $saved = (array) Setting::get('texts', []);

        return collect(self::defaults())
            ->map(fn (string $default, string $key): string => filled($saved[$key] ?? null) ? (string) $saved[$key] : $default)
            ->all();
    }

    public static function get(string $key): string
    {
        return self::all()[$key] ?? '';
    }

    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return collect(self::SECTIONS)->flatMap(fn (array $fields): array => array_map(fn (array $field): string => $field[1], $fields))->all();
    }

    /**
     * Paragraphs from a long text (blank lines separate them).
     *
     * @return array<int, string>
     */
    public static function paragraphs(string $key): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', self::get($key)) ?: [])));
    }
}
