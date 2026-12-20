<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Response;

/**
 * Pré-visualização via link assinado (gerado no painel), em qualquer status.
 */
class PostPreviewController extends Controller
{
    public function __invoke(Post $post): Response
    {
        $post->load('tags');

        return response()
            ->view('pages.posts.show', ['post' => $post, 'isPreview' => true])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
