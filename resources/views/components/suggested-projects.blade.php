{{-- Projetos afins escolhidos no painel ("Veja também"). --}}
@props(['projects', 'title'])

@if ($projects->isNotEmpty())
    <section class="container section-block">
        <h2 class="heading-lg post-rows__title">{{ $title }}</h2>
        <div class="project-row project-row--trio">
            @foreach ($projects as $suggestedProject)
                <x-project-card :project="$suggestedProject" heading="h3" />
            @endforeach
        </div>
    </section>
@endif
