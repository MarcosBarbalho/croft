<section class="container section-block">
    <header class="steps-heading">
        <div>
            @if ($eyebrow)
                <p class="eyebrow">{{ $eyebrow }}</p>
            @endif
            <h2 class="heading-xl">{{ $title }}</h2>
        </div>
        @if ($intro)
            <p class="text-soft">{{ $intro }}</p>
        @endif
    </header>

    <ol class="steps" data-line="center">
        @foreach ($steps as $step)
            <li class="step-card">
                <span class="step-card__number" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <h3 class="step-card__title">{{ $step['title'] ?? '' }}</h3>
                @if (! empty($step['text']))
                    <p class="step-card__text">{{ $step['text'] }}</p>
                @endif
            </li>
        @endforeach
    </ol>
</section>
