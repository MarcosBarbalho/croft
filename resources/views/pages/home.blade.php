{{-- Home sem título próprio: o <title> fica só com o nome do site. --}}
<x-layouts.app>
    <x-page-header :title="config('app.name')" :lead="__('site.meta.default_description')" />

    <section class="container stack">
        <p class="placeholder">{{ __('site.placeholder') }}</p>
        <p>
            <a class="button" href="{{ route('projects.index') }}">{{ __('site.nav.projects') }}</a>
            <a class="button button--outline" href="{{ route('contact') }}">{{ __('site.nav.contact') }}</a>
        </p>
    </section>
</x-layouts.app>
