<x-layouts.app :title="$post->title" :description="$post->seoDescription()" :noindex="$isPreview">
    @if ($isPreview)
        <p class="preview-banner" role="status">{{ __('posts.preview_banner') }}</p>
    @endif

    <article class="container container--narrow post">
        <header class="post__header">
            @if ($post->published_at)
                <time class="post__date" datetime="{{ $post->published_at->toIso8601String() }}">
                    {{ $post->published_at->isoFormat('LL') }}
                </time>
            @endif

            <h1>{{ $post->title }}</h1>

            @if ($post->excerpt)
                <p class="post__lead">{{ $post->excerpt }}</p>
            @endif

            <x-tag-list :tags="$post->tags" />
        </header>

        @if ($coverUrl = $post->coverUrl('large'))
            <img class="post__cover" src="{{ $coverUrl }}" alt="" fetchpriority="high" decoding="async">
        @endif

        <div class="prose">
            {{ $post->renderedContent() }}
        </div>

        <footer class="post__footer">
            <a href="{{ route('posts.index') }}">&larr; {{ __('site.pages.blog.back') }}</a>
        </footer>
    </article>
</x-layouts.app>
