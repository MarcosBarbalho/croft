{{--
    Botões redondos das redes sociais. Ícones prontos são SVG do repositório (inline,
    cor do tema); o ícone enviado pelo cliente é usado só como máscara CSS, então
    nenhum código dele roda na página.
--}}
@props(['links'])

@if (count($links) > 0)
    <ul {{ $attributes->class('social-links') }}>
        @foreach ($links as $link)
            <li>
                <a class="social-links__item" href="{{ $link->url }}" target="_blank" rel="noopener me">
                    <span class="visually-hidden">{{ $link->label }}</span>
                    @if ($link->iconUrl)
                        <span class="social-links__mask" aria-hidden="true" style="--icon: url('{{ $link->iconUrl }}')"></span>
                    @else
                        {!! $link->network->svg() !!}
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
@endif
