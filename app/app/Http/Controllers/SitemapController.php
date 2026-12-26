<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * The public pages, for search engines.
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [route('home'), route('about'), route('bottega'), route('privacy')];

        return response()->view('sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }
}
