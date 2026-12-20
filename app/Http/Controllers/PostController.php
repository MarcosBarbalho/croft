<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\Pages\BlogViews;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(): View
    {
        return BlogViews::listing(Post::published(), null);
    }

    /**
     * Só posts publicados (e com data alcançada) são acessíveis; o resto é 404.
     */
    public function show(string $slug): View
    {
        $post = Post::published()->with(['tags', 'media'])->where('slug', $slug)->firstOrFail();

        return BlogViews::post($post, isPreview: false);
    }
}
