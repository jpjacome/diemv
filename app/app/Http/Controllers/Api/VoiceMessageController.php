<?php

namespace App\Http\Controllers\Api;

use App\Enums\VoiceMessageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVoiceMessageRequest;
use App\Mail\VoiceReceived;
use App\Models\Fan;
use App\Models\VoiceMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class VoiceMessageController extends Controller
{
    /**
     * Approved voices, never more than their place: three for «Escucha a los demás» in the pop-up, or a longer
     * shuffled list (`?todas=1`) for the anonymous-messages player.
     */
    public function index(Request $request): JsonResponse
    {
        $voices = VoiceMessage::query()->approved()->with('fan')->inRandomOrder()->limit($request->boolean('todas') ? 40 : 3)->get()
            ->map(fn (VoiceMessage $voice): array => [
                'id' => $voice->id,
                'place' => $voice->fan->placeLabel(),
                'duration' => $voice->duration,
                'url' => route('voices.play', $voice),
            ]);

        return response()->json(['voices' => $voices]);
    }

    /**
     * «Enviar mi audio»: saved privately as pending; nothing plays until someone approves it.
     */
    public function store(StoreVoiceMessageRequest $request): JsonResponse
    {
        $fan = Fan::find($request->session()->get('fan_id'));
        abort_if($fan === null, 403, 'Primero deja tu correo.');

        $file = $request->file('audio');
        $voice = $fan->voiceMessages()->create([
            'path' => $file->store('voices', 'local'),
            'mime' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize(),
            'duration' => $request->filled('duration') ? round($request->float('duration'), 2) : null,
            'status' => VoiceMessageStatus::Pending,
            'voice_release_at' => now(),
        ]);

        Mail::to($fan->email)->queue(new VoiceReceived($voice));

        return response()->json(['id' => $voice->id], 201);
    }
}
