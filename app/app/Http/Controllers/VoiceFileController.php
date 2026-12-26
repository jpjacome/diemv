<?php

namespace App\Http\Controllers;

use App\Models\VoiceMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Audio files live on the private disk. The public only ever gets approved ones; the admin hears everything.
 * BinaryFileResponse supports range requests, which iOS needs to play audio.
 */
class VoiceFileController extends Controller
{
    public function play(VoiceMessage $voiceMessage): BinaryFileResponse
    {
        abort_unless($voiceMessage->isApproved(), 404);

        return $this->file($voiceMessage);
    }

    /**
     * The admin's player; with ?descargar=1 the browser saves the file instead.
     */
    public function review(Request $request, VoiceMessage $voiceMessage): BinaryFileResponse
    {
        $response = $this->file($voiceMessage);

        if ($request->boolean('descargar')) {
            $extension = pathinfo($voiceMessage->path, PATHINFO_EXTENSION) ?: 'audio';
            $response->setContentDisposition('attachment', "diemv-audio-{$voiceMessage->id}.{$extension}");
        }

        return $response;
    }

    private function file(VoiceMessage $voiceMessage): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($voiceMessage->path), 404);

        return response()->file($disk->path($voiceMessage->path), [
            'Content-Type' => $voiceMessage->mime,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
