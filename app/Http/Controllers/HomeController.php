<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Project;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const int HIGHLIGHTS = 3;

    public function __invoke(): View
    {
        return view('pages.home', [
            // Destaques primeiro, depois a ordem manual do portfólio.
            'projects' => Project::published()->orderByDesc('is_featured')->ordered()->take(self::HIGHLIGHTS)->get(),
            'posts' => Post::published()->with(['tags', 'media'])->latest('published_at')->take(self::HIGHLIGHTS)->get(),
        ]);
    }
}
