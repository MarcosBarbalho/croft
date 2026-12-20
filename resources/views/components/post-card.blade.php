{{-- Post em card: capa em cima, texto embaixo; o card inteiro é o link. --}}
@props(['post', 'heading' => 'h2'])

<a {{ $attributes->class('post-card') }} href="{{ route('posts.show', $post->slug) }}">
    @if ($coverUrl = $post->coverUrl('card'))
        <img class="post-card__image" src="{{ $coverUrl }}" alt="" loading="lazy" decoding="async">
    @else
        <span class="post-card__image media-placeholder" aria-hidden="true"></span>
    @endif
    <span class="post-meta post-card__meta">
        <x-post-date :post="$post" />
        @if ($tagName = $post->tags->first()?->name)
            <span class="pill">{{ $tagName }}</span>
        @endif
    </span>
    <{{ $heading }} class="post-card__title">{{ $post->title }}</{{ $heading }}>
    @if ($post->excerpt)
        <span class="post-card__excerpt">{{ $post->excerpt }}</span>
    @endif
    <span class="arrow-circle post-card__arrow" aria-hidden="true"><x-heroicon-o-arrow-right /></span>
</a>
