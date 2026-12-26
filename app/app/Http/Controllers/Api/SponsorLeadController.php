<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSponsorLeadRequest;
use App\Models\SponsorLead;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class SponsorLeadController extends Controller
{
    /**
     * «¿Quieres auspiciar? Déjanos tu correo». The same email twice stays one row, and the answer doesn't tell.
     */
    public function store(StoreSponsorLeadRequest $request): Response
    {
        SponsorLead::firstOrCreate(['email' => Str::lower($request->string('email')->trim()->toString())]);

        return response()->noContent();
    }
}
