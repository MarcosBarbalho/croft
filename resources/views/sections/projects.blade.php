@if ($projects->isNotEmpty())
    <section class="section container">
        <header class="section__header">
            <div>
                @if ($eyebrow)
                    <p class="eyebrow">{{ $eyebrow }}</p>
                @endif
                <h2 class="section__title">{{ $title }}</h2>
                @if ($intro)
                    <p class="section__intro">{{ $intro }}</p>
                @endif
            </div>
            <a class="section__link" href="{{ route('projects.index') }}">{{ $link_label }} &rarr;</a>
        </header>

        <div class="card-grid">
            @foreach ($projects as $project)
                <x-project-card :project="$project" />
            @endforeach
        </div>
    </section>
@endif
