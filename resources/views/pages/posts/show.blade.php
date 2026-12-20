<x-layouts.app :title="$post->title" :description="$post->meta_description ?? $post->excerpt">
    <x-page-header :title="$post->title" :lead="$post->excerpt" />

    <section class="container container--narrow">
        <p class="placeholder">{{ __('site.placeholder') }}</p>
    </section>
</x-layouts.app>
