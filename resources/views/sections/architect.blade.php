<section class="architect">
    <div class="architect__content" data-line="left">
        {{-- No celular vira um card sobre a foto. --}}
        <div class="architect__card overlap-card">
            @if ($eyebrow)
                <p class="eyebrow">{{ $eyebrow }}</p>
            @endif
            <div>
                <h2 class="heading-xl">{{ $architect->name }}</h2>
                @if ($architect->credentials())
                    <p class="architect__credentials">{{ $architect->credentials() }}</p>
                @endif
            </div>
        </div>
        @if ($quote)
            <blockquote class="architect__quote"><p>“{{ $quote }}”</p></blockquote>
        @endif
        <x-social-links class="social-links--large" :links="$socialLinks" />
    </div>

    @if ($photo = $architect->photoImage())
        <x-section-image class="architect__photo bleed-right" :image="$photo" sizes="(width >= 64rem) 55vw, 100vw" />
    @else
        <div class="architect__photo bleed-right media-placeholder" aria-hidden="true"></div>
    @endif
</section>
