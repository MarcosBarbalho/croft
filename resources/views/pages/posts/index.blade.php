@php
    $title = $tag ? __('site.pages.blog.tag_title', ['tag' => $tag->name]) : __('site.pages.blog.title');
@endphp

<x-layouts.app :title="$title">
    <x-page-header :title="$title" :lead="$tag ? null : __('site.pages.blog.lead')" />

    <section class="container">
        @if ($posts->isEmpty())
            <p class="placeholder">{{ __('site.pages.blog.empty') }}</p>
        @else
            <div class="post-grid">
                @foreach ($posts as $post)
                    <x-post-card :post="$post" />
                @endforeach
            </div>

            <x-pagination :paginator="$posts" />
        @endif
    </section>
</x-layouts.app>
