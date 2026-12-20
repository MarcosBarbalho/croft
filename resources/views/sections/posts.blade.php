@if ($posts->isNotEmpty())
    <section class="section container">
        <header class="section__header">
            <div>
                @if ($eyebrow)
                    <p class="eyebrow">{{ $eyebrow }}</p>
                @endif
                <h2 class="section__title">{{ $title }}</h2>
            </div>
            <a class="section__link" href="{{ route('posts.index') }}">{{ $link_label }} &rarr;</a>
        </header>

        <div class="card-grid">
            @foreach ($posts as $post)
                <x-post-card :post="$post" heading="h3" />
            @endforeach
        </div>
    </section>
@endif
