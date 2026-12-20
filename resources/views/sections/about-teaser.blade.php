<section class="section container about-teaser">
    <div class="about-teaser__media">
        @if ($image)
            <x-section-image class="about-teaser__image" :image="$image" sizes="(min-width: 64rem) 50vw, 100vw" />
        @else
            <div class="about-teaser__image media-placeholder" aria-hidden="true"></div>
        @endif
    </div>

    <div class="about-teaser__content">
        @if ($eyebrow)
            <p class="eyebrow">{{ $eyebrow }}</p>
        @endif
        <h2 class="section__title">{{ $title }}</h2>
        @if ($text)
            <p>{{ $text }}</p>
        @endif
        <a class="section__link" href="{{ route('about') }}">{{ $link_label }} &rarr;</a>
    </div>
</section>
