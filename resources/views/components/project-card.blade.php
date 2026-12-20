@props(['project', 'heading' => 'h3'])

<article class="project-card">
    {{-- Capa do projeto: medialibrary no passo 7.2. --}}
    <div class="project-card__media media-placeholder" aria-hidden="true"></div>

    <p class="project-card__meta">
        {{ collect([$project->category?->getLabel(), $project->location, $project->year])->filter()->implode(' · ') }}
    </p>

    <{{ $heading }} class="project-card__title">
        <a href="{{ route('projects.show', $project->slug) }}">{{ $project->title }}</a>
    </{{ $heading }}>
</article>
