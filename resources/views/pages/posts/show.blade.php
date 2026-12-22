<x-layouts.app :title="$post->title" :description="$post->seoDescription()" :noindex="$isPreview">
    @if ($isPreview)
        <p class="preview-banner" role="status">{{ __('posts.preview_banner') }}</p>
    @endif

    <article class="post">
        <header class="post__header container">
            <p class="post__meta">
                <a href="{{ route('posts.index') }}">{{ app(App\Settings\LayoutSettings::class)->nav_blog }}</a>
                <span aria-hidden="true">/</span>
                <x-post-date :post="$post" />
                @if ($post->published_at) · @endif
                {{ trans_choice('pages.blog.reading_time', $post->readingMinutes()) }}
            </p>
            <h1 class="post__title">{{ $post->title }}</h1>
            @if ($post->excerpt)
                <p class="post__lead">{{ $post->excerpt }}</p>
            @endif
            @if ($post->tags->isNotEmpty())
                <ul class="post__tags" role="list">
                    @foreach ($post->tags as $postTag)
                        <li><a class="pill" href="{{ route('posts.tag', $postTag->slug) }}">{{ $postTag->name }}</a></li>
                    @endforeach
                </ul>
            @endif
        </header>

        @if ($coverUrl = $post->coverUrl('large'))
            <div class="container">
                <img class="post__cover" src="{{ $coverUrl }}" alt="" fetchpriority="high" decoding="async">
            </div>
        @endif

        <div class="post__body prose container" x-data="gallery" data-line="right">
            {{ $post->renderedContent() }}
        </div>
    </article>

    <section class="post__after container">
        @if ($project)
            {{-- O post conta o processo; o projeto mostra o resultado. --}}
            <x-related-project :project="$project" :eyebrow="__('pages.blog.related_project')" />
        @endif
        @isset($sections['author'])
            @include($sections['author']->view, $sections['author']->data)
        @endisset
        <a class="text-link text-link--muted" href="{{ route('posts.index') }}">&larr; {{ __('pages.blog.back') }}</a>
    </section>

    @if ($related->isNotEmpty())
        <section class="container section-block">
            <h2 class="heading-lg post-rows__title">{{ __('pages.blog.related') }}</h2>
            <div class="post-rows" data-line="left">
                @foreach ($related as $relatedPost)
                    <x-post-row :post="$relatedPost" />
                @endforeach
            </div>
        </section>
    @endif

    <x-suggested-projects :projects="$suggestedProjects" :title="__('pages.blog.suggested_projects')" />

    @isset($sections['post_cta'])
        @include($sections['post_cta']->view, $sections['post_cta']->data)
    @endisset
</x-layouts.app>
