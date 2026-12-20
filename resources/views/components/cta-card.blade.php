{{--
    Card de chamada: o card inteiro é o link (todas as chamadas levam ao Contato).
    Variantes: wide (largura total, foto), half (meia largura, foto), accent (cor de destaque, sem foto).
--}}
@props(['variant' => 'wide', 'eyebrow' => null, 'title', 'text' => null, 'image' => null, 'href' => null])

<a {{ $attributes->class(['cta-card', "cta-card--{$variant}", 'cta-card--with-image' => $image]) }} href="{{ $href ?? route('contact') }}" data-line="{{ $variant === 'accent' ? 'right' : 'left' }}">
    @if ($image)
        <x-section-image class="cta-card__image" :image="$image" :sizes="$variant === 'half' ? '(width >= 48rem) 50vw, 100vw' : '100vw'" />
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
    <span class="arrow-circle" aria-hidden="true"><x-heroicon-o-arrow-up-right /></span>
</a>
