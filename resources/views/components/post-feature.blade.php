{{-- Post mais recente em destaque: capa grande com o texto sobre ela. --}}
@props(['post', 'latest' => true])

<a class="post-feature" href="{{ route('posts.show', $post->slug) }}">
    @if ($coverUrl = $post->coverUrl('large'))
        <img class="post-feature__image" src="{{ $coverUrl }}" alt="" fetchpriority="high" decoding="async">
    @else
        <span class="post-feature__image media-placeholder" aria-hidden="true"></span>
    @endif
    <span class="post-feature__body">
        <span class="post-meta">
            @if ($latest)
                <span class="eyebrow">{{ __('pages.latest') }}</span><span class="post-feature__separator" aria-hidden="true">·</span>
            @endif
            <x-post-date :post="$post" />
            @if ($tagName = $post->tags->first()?->name)
                <span class="pill">{{ $tagName }}</span>
            @endif
        </span>
        <h2 class="post-feature__title">{{ $post->title }}</h2>
        @if ($post->excerpt)
            <span class="post-feature__excerpt">{{ $post->excerpt }}</span>
        @endif
    </span>
    <span class="arrow-circle" aria-hidden="true"><x-heroicon-o-arrow-right /></span>
</a>
