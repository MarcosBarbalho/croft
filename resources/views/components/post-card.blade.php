@props(['post', 'heading' => 'h2'])

<article @class(['post-card', 'post-card--with-cover' => $post->coverUrl() !== null])>
    @if ($coverUrl = $post->coverUrl('card'))
        {{-- Decorativa: o título logo abaixo já descreve o post. --}}
        <img class="post-card__cover" src="{{ $coverUrl }}" alt="" width="960" height="600" loading="lazy" decoding="async">
    @endif

    @if ($post->published_at)
        <time class="post-card__date" datetime="{{ $post->published_at->toIso8601String() }}">
            {{ $post->published_at->isoFormat('LL') }}
        </time>
    @endif

    <{{ $heading }} class="post-card__title">
        <a href="{{ route('posts.show', $post->slug) }}">{{ $post->title }}</a>
    </{{ $heading }}>

    @if ($post->excerpt)
        <p class="post-card__excerpt">{{ $post->excerpt }}</p>
    @endif

    <x-tag-list :tags="$post->tags" />
</article>
