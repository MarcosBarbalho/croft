{{-- O card inteiro é o link: todas as chamadas do site levam à página de contato. --}}
<div class="section container">
    <a @class(['cta-card', "cta-card--{$variant}", 'cta-card--with-image' => $image]) href="{{ route('contact') }}">
        @if ($image)
            <x-section-image class="cta-card__image" :image="$image" />
        @endif
        <span class="cta-card__body">
            @if ($eyebrow)
                <span class="eyebrow">{{ $eyebrow }}</span>
            @endif
            <span class="cta-card__title">{{ $title }}</span>
            @if ($text)
                <span class="cta-card__text">{{ $text }}</span>
            @endif
        </span>
        <span class="cta-card__arrow" aria-hidden="true">&rarr;</span>
    </a>
</div>
