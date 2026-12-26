<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use App\Models\Release;
use App\Models\Setting;
use App\Support\SiteCopy;
use Illuminate\View\View;

/**
 * About on its own page, with its own address for the press: the same text and photos as on the brick.
 */
class AboutController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.about', [
            't' => SiteCopy::all(),
            'paragraphs' => SiteCopy::paragraphs('about.body'),
            'photos' => Photo::query()->orderBy('sort')->get(),
            'socials' => Setting::socials(),
            'playlist' => Release::playlist(),
        ]);
    }
}
