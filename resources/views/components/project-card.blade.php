{{-- Projeto com a legenda abaixo da capa (linha "trio" da listagem). --}}
@props(['project', 'heading' => 'h2'])

<a {{ $attributes->class('project-card') }} href="{{ route('projects.show', $project->slug) }}">
    <x-project-cover class="project-card__image" :project="$project" sizes="(width >= 48rem) 33vw, 100vw" />
    <span class="project-card__meta">{{ $project->meta() }}</span>
    <{{ $heading }} class="project-card__title">{{ $project->title }}</{{ $heading }}>
</a>
