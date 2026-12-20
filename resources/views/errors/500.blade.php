<x-layouts.app :title="__('site.errors.500.title')">
    <x-page-header :title="__('site.errors.500.title')" :lead="__('site.errors.500.message')" />

    <section class="container">
        <a class="button" href="{{ url('/') }}">{{ __('site.errors.back_home') }}</a>
    </section>
</x-layouts.app>
