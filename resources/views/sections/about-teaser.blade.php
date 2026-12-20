{{-- Foto encostada na borda esquerda com o card do texto sobreposto. --}}
<section class="about-teaser section-block">
    @if ($image)
        <x-section-image class="about-teaser__image bleed-left" :image="$image" sizes="(width >= 64rem) 62vw, 100vw" />
    @else
        <div class="about-teaser__image bleed-left media-placeholder" aria-hidden="true"></div>
    @endif

    <div class="about-teaser__card" data-line="right">
        @if ($eyebrow)
            <p class="eyebrow">{{ $eyebrow }}</p>
        @endif
        <h2 class="heading-lg">{{ $title }}</h2>
        @if ($text)
            <p class="text-muted">{{ $text }}</p>
        @endif
        <a class="button button--outline" href="{{ route('about') }}">{{ $link_label }}</a>
    </div>
</section>
