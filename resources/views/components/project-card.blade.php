{{-- Projeto com a legenda abaixo da capa (linha "trio" da listagem). --}}
@props(['project', 'heading' => 'h2'])

<a {{ $attributes->class('project-card') }} href="{{ route('projects.show', $project->slug) }}">
    {{-- Capa do projeto: medialibrary na etapa de projetos. --}}
    <span class="project-card__image media-placeholder" aria-hidden="true"></span>
    <span class="project-card__meta">{{ $project->meta() }}</span>
    <{{ $heading }} class="project-card__title">{{ $project->title }}</{{ $heading }}>
</a>
