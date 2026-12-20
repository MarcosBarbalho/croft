<section class="split-hero">
    <div class="split-hero__content" data-line="center">
        @if ($eyebrow)
            <p class="eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1 class="display-title">{{ $title }}</h1>
        @if ($lead)
            <p class="lead">{{ $lead }}</p>
        @endif
    </div>

    @if ($image)
        <x-section-image class="split-hero__image bleed-right" :image="$image" sizes="(width >= 64rem) 50vw, 100vw" :eager="true" />
    @else
        <div class="split-hero__image bleed-right media-placeholder" aria-hidden="true"></div>
    @endif
</section>
