@props(['post'])

<article class="post-card">
    @if ($post->published_at)
        <time class="post-card__date" datetime="{{ $post->published_at->toIso8601String() }}">
            {{ $post->published_at->isoFormat('LL') }}
        </time>
    @endif

    <h2 class="post-card__title">
        <a href="{{ route('posts.show', $post->slug) }}">{{ $post->title }}</a>
    </h2>

    @if ($post->excerpt)
        <p class="post-card__excerpt">{{ $post->excerpt }}</p>
    @endif

    <x-tag-list :tags="$post->tags" />
</article>
