{{-- Carrossel do topo. Por enquanto uma faixa com rolagem horizontal; o componente Alpine vem com a nova home. --}}
<section class="carousel" aria-roledescription="carousel" aria-label="{{ __('pages.carousel_label') }}">
    @if ($slides === [])
        <div class="carousel__slide media-placeholder" aria-hidden="true"></div>
    @else
        <ul class="carousel__track">
            @foreach ($slides as $slide)
                <li class="carousel__slide" aria-roledescription="slide">
                    <x-section-image class="carousel__image" :image="$slide['image']" :eager="$loop->first" />
                    @if ($slide['caption'] || $slide['url'])
                        <p class="carousel__caption">
                            @if ($slide['url'])
                                <a href="{{ $slide['url'] }}">{{ $slide['caption'] ?: __('pages.see_project') }}</a>
                            @else
                                {{ $slide['caption'] }}
                            @endif
                        </p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
