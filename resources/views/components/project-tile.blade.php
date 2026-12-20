{{-- Projeto com a legenda sobre a capa; o tile inteiro é o link. --}}
@props(['project', 'size' => 'small', 'latest' => false])

<a {{ $attributes->class(['project-tile', "project-tile--{$size}"]) }} href="{{ route('projects.show', $project->slug) }}">
    {{-- Capa do projeto: medialibrary na etapa de projetos. --}}
    <span class="project-tile__image media-placeholder" aria-hidden="true"></span>
    <span class="project-tile__caption">
        <span class="project-tile__meta">{{ collect([$latest ? __('pages.latest') : null, $project->meta()])->filter()->implode(' · ') }}</span>
        <span class="project-tile__title">{{ $project->title }}</span>
    </span>
</a>
