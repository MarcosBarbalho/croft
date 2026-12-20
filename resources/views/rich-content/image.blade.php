<figure class="content-figure">
    <img src="{{ $url }}" alt="{{ $alt }}" loading="lazy" decoding="async">
    @if ($caption !== '')
        <figcaption>{{ $caption }}</figcaption>
    @endif
</figure>
