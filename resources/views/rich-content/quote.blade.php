{{-- Citação em destaque (bloco do editor): bem maior que o texto, com autor opcional. --}}
<figure class="pull-quote">
    <blockquote>
        <p>{{ $quote }}</p>
    </blockquote>
    @if ($author !== '')
        <figcaption>{{ $author }}</figcaption>
    @endif
</figure>
