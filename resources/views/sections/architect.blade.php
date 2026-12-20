<section class="section container architect">
    <div class="architect__media">
        @if ($photo)
            <x-section-image class="architect__photo" :image="$photo" sizes="(min-width: 64rem) 50vw, 100vw" />
        @else
            <div class="architect__photo media-placeholder" aria-hidden="true"></div>
        @endif
    </div>

    <div class="architect__content">
        @if ($eyebrow)
            <p class="eyebrow">{{ $eyebrow }}</p>
        @endif
        <h2 class="section__title">{{ $name }}</h2>
        @if ($registration)
            <p class="architect__registration">{{ $registration }}</p>
        @endif
        @if ($quote)
            <blockquote class="architect__quote"><p>{{ $quote }}</p></blockquote>
        @endif
        <x-social-links :links="$socialLinks" />
    </div>
</section>
