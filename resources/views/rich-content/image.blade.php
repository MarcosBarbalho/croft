{{-- Imagem do texto rico; o link abre a foto ampliada (PhotoSwipe) e funciona sem JS. Na prévia do editor, só a foto. --}}
<figure class="content-figure content-figure--{{ $align->value }}">
    @if ($isPreview)
        <img src="{{ $url }}" alt="{{ $alt }}" loading="lazy" decoding="async">
    @else
        <a href="{{ $url }}" data-gallery-item aria-label="{{ __('site.enlarge_photo') }}">
            <img src="{{ $url }}" alt="{{ $alt }}" loading="lazy" decoding="async">
            <span class="zoom-badge" aria-hidden="true"><x-heroicon-o-magnifying-glass-plus /></span>
        </a>
    @endif
    @if ($caption !== '')
        <figcaption>{{ $caption }}</figcaption>
    @endif
</figure>
