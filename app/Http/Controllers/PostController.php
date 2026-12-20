<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\View\View;

class PostController extends Controller
{
    public const int PER_PAGE = 9;

    public function index(): View
    {
        return view('pages.posts.index', [
            'posts' => Post::published()->with(['tags', 'media'])->latest('published_at')->paginate(self::PER_PAGE),
            'tag' => null,
        ]);
    }

    /**
     * Só posts publicados (e com data alcançada) são acessíveis; o resto é 404.
     */
    public function show(string $slug): View
    {
        $post = Post::published()->with(['tags', 'media'])->where('slug', $slug)->firstOrFail();

        return view('pages.posts.show', ['post' => $post, 'isPreview' => false]);
    }
}
