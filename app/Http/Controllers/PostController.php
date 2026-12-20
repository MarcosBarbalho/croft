<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(): View
    {
        return view('pages.posts.index');
    }

    /**
     * Só posts publicados (e com data alcançada) são acessíveis; o resto é 404.
     */
    public function show(string $slug): View
    {
        $post = Post::published()->where('slug', $slug)->firstOrFail();

        return view('pages.posts.show', ['post' => $post]);
    }
}
