@if ($posts->isNotEmpty())
    <section class="section-block container">
        <header class="section-heading">
            <div>
                @if ($eyebrow)
                    <p class="eyebrow">{{ $eyebrow }}</p>
                @endif
                <h2 class="heading-xl">{{ $title }}</h2>
            </div>
            <a class="text-link" href="{{ route('posts.index') }}">{{ $link_label }} <span aria-hidden="true">&rarr;</span></a>
        </header>

        <div class="post-rows" data-line="left">
            @foreach ($posts as $post)
                <x-post-row :post="$post" />
            @endforeach
        </div>
    </section>
@endif
