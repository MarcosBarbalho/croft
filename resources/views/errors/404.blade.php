<x-layouts.app :title="__('site.errors.404.title')">
    <x-page-header :title="__('site.errors.404.title')" :lead="__('site.errors.404.message')" />

    <section class="container">
        <a class="button" href="{{ url('/') }}">{{ __('site.errors.back_home') }}</a>
    </section>
</x-layouts.app>
