{{-- Carrossel em tela cheia (Embla). Sem JS, mostra a primeira foto. --}}
<section
    class="hero-carousel"
    aria-roledescription="carousel"
    aria-label="{{ __('pages.carousel.label') }}"
    x-data="carousel"
    @keydown.left="prev()"
    @keydown.right="next()"
>
    <div class="hero-carousel__viewport" x-ref="viewport">
        <ul class="hero-carousel__track">
            @forelse ($slides as $slide)
                <li class="hero-carousel__slide @if ($loop->first) is-active @endif" aria-roledescription="slide" aria-label="{{ __('pages.carousel.slide', ['current' => $loop->iteration, 'total' => count($slides)]) }}">
                    <x-section-image class="hero-carousel__image" :image="$slide['image']" :eager="$loop->first" />
                    @if ($slide['eyebrow'] || $slide['title'] || $slide['url'])
                        <div class="hero-carousel__caption container">
                            @if ($slide['eyebrow'])
                                <p class="eyebrow">{{ $slide['eyebrow'] }}</p>
                            @endif
                            @if ($slide['title'])
                                <p class="hero-carousel__title">{{ $slide['title'] }}</p>
                            @endif
                            @if ($slide['url'])
                                <a class="button" href="{{ $slide['url'] }}">{{ $link_label }} <x-heroicon-m-arrow-right class="button__icon" /></a>
                            @endif
                        </div>
                    @endif
                </li>
            @empty
                <li class="hero-carousel__slide is-active"><div class="hero-carousel__image media-placeholder" aria-hidden="true"></div></li>
            @endforelse
        </ul>
    </div>

    @if (count($slides) > 1)
        <div class="hero-carousel__controls" x-cloak>
            <p class="hero-carousel__counter" aria-hidden="true"><span x-text="pad(index + 1)">01</span> <span class="hero-carousel__total">/ {{ str_pad((string) count($slides), 2, '0', STR_PAD_LEFT) }}</span></p>
            <div class="hero-carousel__dots">
                @foreach ($slides as $slide)
                    <button type="button" class="hero-carousel__dot" :class="{ 'is-active': index === {{ $loop->index }} }" @click="goTo({{ $loop->index }})">
                        <span class="visually-hidden">{{ __('pages.carousel.go_to', ['number' => $loop->iteration]) }}</span>
                    </button>
                @endforeach
            </div>
            <div class="hero-carousel__buttons">
                <button type="button" class="round-button" @click="prev()"><span class="visually-hidden">{{ __('pages.carousel.previous') }}</span><x-heroicon-o-chevron-left /></button>
                <button type="button" class="round-button" @click="toggle()" x-show="embla?.plugins().autoplay">
                    <span class="visually-hidden" x-text="playing ? @js(__('pages.carousel.pause')) : @js(__('pages.carousel.play'))"></span>
                    <x-heroicon-o-pause x-show="playing" />
                    <x-heroicon-o-play x-show="!playing" />
                </button>
                <button type="button" class="round-button" @click="next()"><span class="visually-hidden">{{ __('pages.carousel.next') }}</span><x-heroicon-o-chevron-right /></button>
            </div>
        </div>
    @endif

    <a class="hero-carousel__scroll" href="#conteudo" data-line="center">
        {{ $scroll_label }}
        <span class="round-button round-button--small" aria-hidden="true"><x-heroicon-o-chevron-down /></span>
    </a>
</section>
<span id="conteudo"></span>
