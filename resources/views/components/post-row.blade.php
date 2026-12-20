{{-- Post em linha, com a capa de fundo atrás de um véu escuro; a linha inteira é o link. --}}
@props(['post', 'heading' => 'h3'])

<a {{ $attributes->class('post-row') }} href="{{ route('posts.show', $post->slug) }}">
    @if ($coverUrl = $post->coverUrl('card'))
        <img class="post-row__image" src="{{ $coverUrl }}" alt="" loading="lazy" decoding="async">
    @endif
    @if ($post->published_at)
        <time class="post-row__date" datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->isoFormat('LL') }}</time>
    @endif
    <{{ $heading }} class="post-row__title">{{ $post->title }}</{{ $heading }}>
    @if ($tag = $post->tags->first())
        <span class="pill">{{ $tag->name }}</span>
    @endif
    <span class="arrow-circle" aria-hidden="true"><x-heroicon-o-arrow-right /></span>
</a>
