<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The fan's audio from «Antes de irte…»: recorded in the browser or uploaded, at most 30 seconds.
 */
class StoreVoiceMessageRequest extends FormRequest
{
    /** Longest audio, in seconds (a little slack for the recorder's last chunk). */
    public const MAX_SECONDS = 30;

    /**
     * What browsers record (Chrome/Android: webm/opus; iOS Safari: mp4/aac) and common uploads. Checked against the
     * file's contents, not its name. A webm or mp4 holding only audio is often detected as video/*.
     */
    public const MIME_TYPES = [
        'audio/webm', 'video/webm', 'audio/ogg', 'audio/opus', 'audio/mp4', 'video/mp4', 'audio/x-m4a', 'audio/aac',
        'audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav', 'audio/wave', 'audio/3gpp', 'video/3gpp',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'audio' => ['required', 'file', 'max:10240', 'mimetypes:'.implode(',', self::MIME_TYPES)],
            'duration' => ['nullable', 'numeric', 'min:0.3', 'max:'.(self::MAX_SECONDS + 1)],
            'voice_release' => ['accepted'],
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'audio.required' => 'Graba o sube tu audio.',
            'audio.max' => 'El archivo pesa más de 10 MB.',
            'audio.mimetypes' => 'Ese archivo no es un audio que podamos usar.',
            'audio.uploaded' => 'No pudimos recibir tu audio. Prueba otra vez.',
            'duration.max' => 'Tu audio dura más de '.self::MAX_SECONDS.' segundos.',
            'voice_release.accepted' => 'Marca la casilla para autorizar el uso de tu voz.',
            'website.prohibited' => 'No pudimos guardar tu audio.',
        ];
    }
}
