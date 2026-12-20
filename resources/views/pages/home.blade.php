{{-- Home sem título próprio: o <title> fica só com o nome do site. --}}
<x-layouts.app>
    <section class="hero container">
        <div class="hero__content">
            <p class="eyebrow">{{ __('site.home.eyebrow') }}</p>
            <h1 class="hero__title">{{ __('site.home.title') }}</h1>
            <p class="hero__lead">{{ __('site.home.lead') }}</p>
            <div class="button-group">
                @if ($projectsEnabled)
                    <a class="button" href="{{ route('projects.index') }}">{{ __('site.home.cta_projects') }}</a>
                @endif
                <a class="button button--outline" href="{{ route('contact') }}">{{ __('site.home.cta_contact') }}</a>
            </div>
        </div>

        {{-- Foto de destaque: vem das settings da landing no passo 7.3. --}}
        <div class="hero__media media-placeholder" aria-hidden="true"></div>
    </section>

    @if ($projects->isNotEmpty())
        <section class="section container">
            <header class="section__header">
                <h2 class="section__title">{{ __('site.nav.projects') }}</h2>
                <a class="section__link" href="{{ route('projects.index') }}">{{ __('site.home.see_all') }} &rarr;</a>
            </header>

            <div class="card-grid">
                @foreach ($projects as $project)
                    <x-project-card :project="$project" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($posts->isNotEmpty())
        <section class="section container">
            <header class="section__header">
                <h2 class="section__title">{{ __('site.home.from_blog') }}</h2>
                <a class="section__link" href="{{ route('posts.index') }}">{{ __('site.home.see_all') }} &rarr;</a>
            </header>

            <div class="card-grid">
                @foreach ($posts as $post)
                    <x-post-card :post="$post" heading="h3" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.app>
