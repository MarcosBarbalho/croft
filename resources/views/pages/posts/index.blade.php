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

    {{-- Filtro por tag: botão com o filtro ativo que abre um menu flutuante (funciona sem JS via <details>). --}}
    @if ($tags->isNotEmpty())
        <nav class="tag-filter container" aria-label="{{ __('pages.blog.filter_label') }}">
            <details
                class="tag-filter__menu"
                x-data
                x-on:click.outside="$el.open = false"
                x-on:keydown.escape.prevent="$el.open = false; $el.querySelector('summary').focus()"
                x-on:keydown.down.prevent="$focus.within($refs.options).wrap().next()"
                x-on:keydown.up.prevent="$focus.within($refs.options).wrap().previous()"
            >
                <summary @class(['tag-filter__button', 'tag-filter__button--active' => $tag])>
                    <span class="tag-filter__label">{{ __('pages.blog.filter_button') }}</span>
                    <span class="tag-filter__value">{{ $tag?->name ?? __('pages.blog.all') }}</span>
                    <x-heroicon-m-chevron-down class="tag-filter__chevron" />
                </summary>

                <ul class="tag-filter__options" x-ref="options" role="list">
                    <li>
                        <a class="tag-filter__option" href="{{ route('posts.index') }}" @if (! $tag) aria-current="page" @endif>
                            <span>{{ __('pages.blog.all') }}</span>
                            <span class="tag-filter__count">{{ $publishedCount }}</span>
                        </a>
                    </li>
                    @foreach ($tags as $option)
                        <li>
                            <a class="tag-filter__option" href="{{ route('posts.tag', $option->slug) }}" @if ($tag?->is($option)) aria-current="page" @endif>
                                <span>{{ $option->name }}</span>
                                <span class="tag-filter__count">{{ $option->posts_count }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </details>

            @if ($tag)
                <a class="tag-filter__clear" href="{{ route('posts.index') }}">
                    <x-heroicon-m-x-mark class="tag-filter__clear-icon" />
                    {{ __('pages.blog.clear_filter') }}
                </a>
            @endif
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
