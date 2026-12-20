{{-- $count e $range vêm do controller da listagem. --}}
<header class="listing-header container">
    <div>
        @if ($eyebrow)
            <p class="eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1 class="listing-header__title">{{ $title }}</h1>
    </div>
    <div class="listing-header__aside">
        @if ($intro)
            <p class="lead">{{ $intro }}</p>
        @endif
        @if ($show_count && ($count ?? 0) > 0)
            <p class="text-muted">{{ collect([$count, $range ?? null])->filter()->implode(' · ') }}</p>
        @endif
    </div>
</header>
