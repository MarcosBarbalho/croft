<?php

namespace App\Http\Controllers;

use App\Enums\SitePage;
use App\Models\Page;
use Illuminate\View\View;

class PrivacyController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.privacy', [
            'sections' => Page::sectionsFor(SitePage::Privacy),
            // "Atualizada em": a última publicação da página.
            'updatedAt' => Page::for(SitePage::Privacy)->published_at,
        ]);
    }
}
