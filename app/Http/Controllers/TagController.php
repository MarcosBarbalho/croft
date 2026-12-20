<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\View\View;

class TagController extends Controller
{
    /**
     * Posts publicados de uma tag, no mesmo layout da listagem do blog.
     */
    public function show(string $slug): View
    {
        $tag = Tag::query()->where('slug', $slug)->firstOrFail();

        return view('pages.posts.index', [
            'posts' => $tag->posts()->published()->with(['tags', 'media'])->latest('published_at')->paginate(PostController::PER_PAGE),
            'tag' => $tag,
        ]);
    }
}
