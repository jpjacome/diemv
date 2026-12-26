<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Release;
use App\Support\SiteCopy;
use Illuminate\View\View;

/**
 * «Bottega by DIEM V»: the merch. «Compra ya» opens WhatsApp; nothing is paid on the page.
 */
class BottegaController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.bottega', [
            't' => SiteCopy::all(),
            'products' => Product::query()->forPage()->get(),
            'playlist' => Release::playlist(),
        ]);
    }
}
