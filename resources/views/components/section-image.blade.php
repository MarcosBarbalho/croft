{{-- Foto de seção em WebP com srcset; o ponto focal guia o recorte (object-fit: cover). --}}
@props(['image', 'sizes' => '100vw', 'eager' => false])

<img {{ $attributes }}
    src="{{ $image->src }}"
    srcset="{{ $image->srcset }}"
    sizes="{{ $sizes }}"
    alt="{{ $image->alt }}"
    style="object-position: {{ $image->position }}"
    @if ($eager) fetchpriority="high" @else loading="lazy" @endif
    decoding="async">
