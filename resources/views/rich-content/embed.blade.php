@php
    $provider = $embed->provider->label();
@endphp

{{-- Prévia leve: nada de terceiros carrega até o clique. Sem JavaScript, o link abre a plataforma. --}}
<figure
    @class(['content-embed', 'content-embed--vertical' => $embed->isVertical])
    @unless ($isPreview) x-data="{ playing: false }" @endunless
>
    <div class="content-embed__frame">
        <a
            class="content-embed__facade"
            href="{{ $embed->pageUrl() }}"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="{{ __('rich-content.embed.play', ['provider' => $provider]) }}"
            @unless ($isPreview) x-show="! playing" x-on:click.prevent="playing = true" @endunless
        >
            @if ($thumbnailUrl)
                <img src="{{ $thumbnailUrl }}" alt="" loading="lazy" decoding="async">
            @endif
            <span class="content-embed__play" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg>
            </span>
            <span class="content-embed__provider">{{ $provider }}</span>
        </a>

        @unless ($isPreview)
            <template x-if="playing">
                <iframe
                    src="{{ $embed->iframeSrc() }}"
                    title="{{ __('rich-content.embed.title', ['provider' => $provider]) }}"
                    allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
                    allowfullscreen
                    referrerpolicy="strict-origin-when-cross-origin"
                ></iframe>
            </template>
        @endunless
    </div>

    @if ($caption !== '')
        <figcaption>{{ $caption }}</figcaption>
    @endif
</figure>
