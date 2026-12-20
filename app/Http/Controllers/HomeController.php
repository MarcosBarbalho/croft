<?php

namespace App\Http\Controllers;

use App\Enums\SitePage;
use App\Models\Page;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.home', ['sections' => Page::sectionsFor(SitePage::Home)]);
    }
}
