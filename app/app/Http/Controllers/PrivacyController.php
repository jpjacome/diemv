<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\View\View;

/**
 * The short privacy page (LOPDP): what we keep, why, and how to have it deleted.
 */
class PrivacyController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.privacy', [
            'contactEmail' => Setting::get('contact_email'),
            'socials' => Setting::socials(),
        ]);
    }
}
