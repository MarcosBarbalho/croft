{{-- Mosaico: o projeto mais recente em destaque à esquerda, os três anteriores ao lado. --}}
@if ($projects->isNotEmpty())
    <section class="section-block container">
        <header class="section-heading">
            <div>
                @if ($eyebrow)
                    <p class="eyebrow">{{ $eyebrow }}</p>
                @endif
                <h2 class="heading-xl">{{ $title }}</h2>
                @if ($intro)
                    <p class="section-heading__intro">{{ $intro }}</p>
                @endif
            </div>
            <a class="text-link" href="{{ route('projects.index') }}">{{ $link_label }} <span aria-hidden="true">&rarr;</span></a>
        </header>

        <div class="project-mosaic" data-line="center">
            @foreach ($projects as $project)
                <x-project-tile :project="$project" :size="match ($loop->index) { 0 => 'main', 1 => 'wide', default => 'small' }" :latest="$loop->first" />
            @endforeach
        </div>
    </section>
@endif
