{{-- Índice: lateral e fixo no desktop; recolhível ("Nesta página") no celular. --}}
@if ($toc->items !== [])
    <nav class="toc" aria-labelledby="toc-title" x-data="toc" @resize.window.debounce.150ms="syncLayout()">
        <button type="button" class="toc__toggle" @click="open = !open" :aria-expanded="open.toString()" aria-controls="toc-list">
            <span id="toc-title">{{ __('pages.toc.title') }}<span class="toc__count">: {{ trans_choice('pages.toc.count', count($toc->items)) }}</span></span>
            <x-heroicon-o-chevron-down class="toc__chevron" />
        </button>
        <ol id="toc-list" class="toc__list" x-show="open || desktop" x-collapse>
            @foreach ($toc->items as $item)
                <li>
                    <a href="#{{ $item['id'] }}" :class="{ 'is-active': active === @js($item['id']) }" @click="open = desktop">{{ $item['text'] }}</a>
                </li>
            @endforeach
        </ol>
    </nav>
@endif

<div class="legal-text prose" data-line="left">
    {!! $toc->html !!}
</div>
