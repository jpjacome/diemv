<?php

namespace App\Http\Controllers;

use App\Enums\ReleaseType;
use App\Models\Release;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The mp3s live on the private disk. A published song plays for everyone; a beat only for who typed the password; the
 * admin hears everything. BinaryFileResponse supports range requests, which iOS needs to play audio.
 */
class TrackFileController extends Controller
{
    public function __invoke(Request $request, Release $release): BinaryFileResponse
    {
        if ($request->user() === null) {
            abort_unless($release->is_published, 404);
            abort_if($release->type === ReleaseType::Beat && ! BeatsController::isOpen($request), 403);
        }

        $disk = Storage::disk('local');
        abort_unless($release->audio_path && $disk->exists($release->audio_path), 404);

        return response()->file($disk->path($release->audio_path), [
            'Content-Type' => $disk->mimeType($release->audio_path) ?: 'audio/mpeg',
            // a beat stays out of shared caches and is asked for again each time, so a new password closes it
            'Cache-Control' => $release->type === ReleaseType::Beat ? 'private, no-store' : 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
