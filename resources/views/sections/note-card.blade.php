<a class="cta-card cta-card--accent cta-card--full" href="{{ $href }}">
    <span class="cta-card__body">
        <span class="cta-card__title">{{ $title }}</span>
        @if ($text)
            <span class="cta-card__text">{{ $text }}</span>
        @endif
    </span>
    <span class="arrow-circle" aria-hidden="true"><x-heroicon-o-arrow-up-right /></span>
</a>
