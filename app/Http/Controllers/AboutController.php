<?php

namespace App\Http\Controllers;

use App\Enums\SitePage;
use App\Models\Page;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.about', ['sections' => Page::sectionsFor(SitePage::About)]);
    }
}
