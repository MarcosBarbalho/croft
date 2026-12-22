{{-- Card de um projeto do portfólio (fim do post e bloco "Projeto" no texto). --}}
@props(['project', 'eyebrow'])

<a class="next-project related-project" href="{{ route('projects.show', $project->slug) }}">
    <x-project-cover class="next-project__image" :project="$project" />
    <span class="next-project__body">
        <span class="eyebrow">{{ $eyebrow }}</span>
        <span class="next-project__title">{{ $project->title }}</span>
        <span class="text-soft">{{ $project->meta() }}</span>
    </span>
    <span class="arrow-circle" aria-hidden="true"><x-heroicon-o-arrow-right /></span>
</a>
