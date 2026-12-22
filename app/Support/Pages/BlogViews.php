<?php

namespace App\Support\Pages;

use App\Enums\SitePage;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

/**
 * Views do blog compartilhadas entre controllers (listagem geral e por tag;
 * post publicado e pré-visualização).
 */
final class BlogViews
{
    /** Primeira página: 1 destaque + 2 cards + 6 linhas. */
    public const int PER_PAGE = 9;

    /** Posts em "Continue lendo". */
    public const int RELATED = 3;

    /**
     * @param  Builder<Post>  $query
     */
    public static function listing(Builder $query, ?Tag $tag): View
    {
        /** @var LengthAwarePaginator<int, Post> $posts */
        $posts = $query->with(['tags', 'media'])->latest('published_at')->paginate(self::PER_PAGE);

        return view('pages.posts.index', [
            'sections' => Page::sectionsFor(SitePage::Blog),
            'posts' => $posts,
            'tag' => $tag,
            // Só tags com ao menos um post publicado viram filtro.
            'tags' => Tag::query()
                ->whereHas('posts', fn (Builder $posts) => $posts->published())
                ->withCount(['posts' => self::onlyPublished(...)])
                ->orderBy('name')
                ->get(),
            'publishedCount' => Post::published()->count(),
        ]);
    }

    /**
     * Restringe a contagem de posts de cada tag aos publicados.
     *
     * @param  Builder<Post>  $posts
     */
    private static function onlyPublished(Builder $posts): void
    {
        $posts->published();
    }

    public static function post(Post $post, bool $isPreview): View
    {
        $project = $post->publishedProject();
        $suggested = $post->suggestedPosts();

        return view('pages.posts.show', [
            'post' => $post,
            'isPreview' => $isPreview,
            'project' => $project,
            'sections' => Page::sectionsFor(SitePage::Blog),
            // Posts sugeridos no painel; sem sugestões, os mais recentes.
            'related' => $suggested->isNotEmpty()
                ? $suggested
                : Post::published()->with(['tags', 'media'])->whereKeyNot($post->getKey())->latest('published_at')->limit(self::RELATED)->get(),
            'suggestedProjects' => $post->suggestedProjects(),
        ]);
    }
}
