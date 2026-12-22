{{-- Detalhe do projeto: capa, ficha, texto, galeria orgânica e navegação. --}}
@php
    $facts = array_filter([
        __('pages.projects.facts.location') => $project->location,
        __('pages.projects.facts.year') => $project->year,
        __('pages.projects.facts.area') => $project->area ? Illuminate\Support\Number::format((float) $project->area, locale: 'pt_BR').' m²' : null,
        __('pages.projects.facts.category') => $project->category?->getLabel(),
        __('pages.projects.facts.situation') => $project->situation?->getLabel(),
    ]);
    $galleryRows = $project->galleryRows();
@endphp

<x-layouts.app :title="$project->title" :description="$project->summary" :overlay-header="true">
    <section class="project-hero">
        <x-project-cover class="project-hero__image" :project="$project" :eager="true" />
        <div class="project-hero__caption container">
            <nav class="breadcrumb" aria-label="{{ __('pages.projects.breadcrumb') }}">
                <a href="{{ route('projects.index') }}">{{ app('App\Settings\LayoutSettings')->nav_projects }}</a>
                @if ($project->category)
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('projects.index', ['categoria' => $project->category->value]) }}">{{ $project->category->getLabel() }}</a>
                @endif
            </nav>
            <h1 class="project-hero__title">{{ $project->title }}</h1>
            <p class="project-hero__meta">{{ collect([$project->location, $project->year, $facts[__('pages.projects.facts.area')] ?? null])->filter()->implode(' · ') }}</p>
        </div>
    </section>

    <section class="project-intro container section-block">
        @if ($facts !== [])
            <dl class="facts">
                @foreach ($facts as $label => $value)
                    <div class="facts__row"><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
        @endif
        <div class="project-intro__text" data-line="right">
            @if ($project->summary)
                <p class="project-intro__lead">{{ $project->summary }}</p>
            @endif
            @if ($project->description)
                <div class="prose">{{ App\Support\RichContent::render($project->description) }}</div>
            @endif
        </div>
    </section>

    @if ($galleryRows !== [])
        <section class="project-gallery container" x-data="gallery" aria-label="{{ __('pages.projects.gallery') }}">
            @foreach ($galleryRows as $row)
                <x-project-gallery-row :row="$row" />
            @endforeach
        </section>
    @endif

    @if ($posts->isNotEmpty())
        <section class="container section-block">
            <h2 class="heading-lg post-rows__title">{{ __('pages.projects.posts_title') }}</h2>
            <div class="post-rows" data-line="left">
                @foreach ($posts as $post)
                    <x-post-row :post="$post" />
                @endforeach
            </div>
        </section>
    @endif

    <x-suggested-projects :projects="$suggestedProjects" :title="__('pages.projects.suggested_projects')" />

    @if ($suggestedPosts->isNotEmpty())
        <section class="container section-block">
            <h2 class="heading-lg post-rows__title">{{ __('pages.projects.suggested_posts') }}</h2>
            <div class="post-rows" data-line="right">
                @foreach ($suggestedPosts as $suggestedPost)
                    <x-post-row :post="$suggestedPost" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($next)
        <section class="container section-block">
            <div class="project-nav">
                @if ($previous)
                    <a class="text-link text-link--muted" href="{{ route('projects.show', $previous->slug) }}">&larr; {{ __('pages.projects.previous') }}</a>
                @else
                    <span></span>
                @endif
                <a class="text-link" href="{{ route('projects.index') }}">{{ __('pages.projects.see_all') }}</a>
            </div>
            <a class="next-project" href="{{ route('projects.show', $next->slug) }}" data-line="left">
                <x-project-cover class="next-project__image" :project="$next" />
                <span class="next-project__body">
                    <span class="eyebrow">{{ __('pages.projects.next') }}</span>
                    <span class="next-project__title">{{ $next->title }}</span>
                    <span class="text-soft">{{ $next->meta() }}</span>
                </span>
                <span class="arrow-circle" aria-hidden="true"><x-heroicon-o-arrow-right /></span>
            </a>
        </section>
    @endif

    @isset($sections['detail_cta'])
        @include($sections['detail_cta']->view, $sections['detail_cta']->data)
    @endisset
</x-layouts.app>
