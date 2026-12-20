<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Project;
use App\Settings\LayoutSettings;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const int HIGHLIGHTS = 3;

    public function __invoke(LayoutSettings $layout): View
    {
        // Página desligada no painel: a seção correspondente some da home.
        return view('pages.home', [
            // Destaques primeiro, depois a ordem manual do portfólio.
            'projects' => $layout->projects_enabled
                ? Project::published()->orderByDesc('is_featured')->ordered()->take(self::HIGHLIGHTS)->get()
                : collect(),
            'posts' => $layout->blog_enabled
                ? Post::published()->with(['tags', 'media'])->latest('published_at')->take(self::HIGHLIGHTS)->get()
                : collect(),
            'projectsEnabled' => $layout->projects_enabled,
        ]);
    }
}
