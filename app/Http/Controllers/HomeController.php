<?php

namespace App\Http\Controllers;

use App\Support\GulzodaStorefront;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(GulzodaStorefront $storefront): View
    {
        return view('index', ['storefront' => $storefront->data()]);
    }
}
