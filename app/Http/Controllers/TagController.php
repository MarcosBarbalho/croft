<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use App\Support\Pages\BlogViews;
use Illuminate\View\View;

class TagController extends Controller
{
    /**
     * Posts publicados de uma tag, no mesmo layout da listagem do blog.
     */
    public function show(string $slug): View
    {
        $tag = Tag::query()->where('slug', $slug)->firstOrFail();

        return BlogViews::listing($tag->posts()->published()->getQuery(), $tag);
    }
}
