<x-layouts.app :title="$project->title" :description="$project->summary">
    <x-page-header :title="$project->title" :lead="$project->summary" />

    <section class="container">
        <p class="placeholder">{{ __('site.placeholder') }}</p>
    </section>
</x-layouts.app>
