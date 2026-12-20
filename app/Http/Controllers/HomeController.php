<?php

namespace App\Http\Controllers;

use App\Enums\SitePage;
use App\Models\Page;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $page = Page::for(SitePage::Home);

        return view('pages.home', ['sections' => $page->visibleSections($page->publishedContent())]);
    }
}
