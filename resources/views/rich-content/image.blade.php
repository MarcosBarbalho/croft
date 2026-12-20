{{-- Imagem do texto rico; o link abre a foto ampliada (PhotoSwipe) e funciona sem JS. --}}
<figure class="content-figure">
    <a href="{{ $url }}" data-gallery-item aria-label="{{ __('site.enlarge_photo') }}">
        <img src="{{ $url }}" alt="{{ $alt }}" loading="lazy" decoding="async">
        <span class="zoom-badge" aria-hidden="true"><x-heroicon-o-magnifying-glass-plus /></span>
    </a>
    @if ($caption !== '')
        <figcaption>{{ $caption }}</figcaption>
    @endif
</figure>
