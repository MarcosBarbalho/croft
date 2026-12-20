{{-- Card pequeno com foto de fundo; o card inteiro é o link. --}}
@props(['href', 'eyebrow' => null, 'title', 'image' => null])

<a {{ $attributes->class(['link-card', 'link-card--with-image' => $image]) }} href="{{ $href }}">
    @if ($image)
        <x-section-image class="link-card__image" :image="$image" sizes="(width >= 48rem) 30vw, 100vw" />
    @endif
    <span class="link-card__body">
        @if ($eyebrow)
            <span class="link-card__eyebrow">{{ $eyebrow }}</span>
        @endif
        <span class="link-card__title">{{ $title }}</span>
    </span>
    <span class="arrow-circle arrow-circle--small" aria-hidden="true"><x-heroicon-o-arrow-up-right /></span>
</a>
