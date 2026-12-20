{{-- Blog: na primeira página, destaque + dois cards + "Mais posts"; nas demais, só as linhas. --}}
@php
    $header = $sections['header'];
    $title = $tag ? __('pages.blog.tag_title', ['tag' => $tag->name]) : $header->data['title'];
    $isFirstPage = $posts->onFirstPage();
    $items = $posts->getCollection()->values();
    [$featured, $cards, $rows] = $isFirstPage
        ? [$items->first(), $items->slice(1, 2), $items->slice(3)]
        : [null, collect(), $items];
@endphp

<x-layouts.app :title="$title" :description="$header->data['intro'] ?? null">
    @include($header->view, [...$header->data, 'count' => null])

    @if ($tags->isNotEmpty())
        <nav class="filter-pills container" aria-label="{{ __('pages.blog.filter_label') }}">
            <a class="filter-pill" href="{{ route('posts.index') }}" @if (! $tag) aria-current="page" @endif>{{ __('pages.blog.all') }}</a>
            @foreach ($tags as $option)
                <a class="filter-pill" href="{{ route('posts.tag', $option->slug) }}" @if ($tag?->is($option)) aria-current="page" @endif>{{ $option->name }}</a>
            @endforeach
        </nav>
    @endif

    <section class="container section-block blog-listing">
        @if ($items->isEmpty())
            <p class="placeholder">{{ __('pages.blog.empty') }}</p>
        @endif

        @if ($featured)
            <x-post-feature :post="$featured" :latest="! $tag" />
        @endif

        @if ($cards->isNotEmpty())
            <div class="post-cards" data-line="right">
                @foreach ($cards as $post)
                    <x-post-card :post="$post" />
                @endforeach
            </div>
        @endif

        @if ($rows->isNotEmpty())
            <div class="post-rows" data-line="left">
                @if ($isFirstPage)
                    <h2 class="heading-lg post-rows__title">{{ __('pages.blog.more') }}</h2>
                @endif
                @foreach ($rows as $post)
                    <x-post-row :post="$post" :heading="$isFirstPage ? 'h3' : 'h2'" />
                @endforeach
            </div>
        @endif

        <x-pagination :paginator="$posts" />
    </section>

    @isset($sections['listing_cta'])
        @include($sections['listing_cta']->view, $sections['listing_cta']->data)
    @endisset
</x-layouts.app>
