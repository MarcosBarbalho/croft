<header class="page-intro">
    @if ($eyebrow)
        <p class="eyebrow">{{ $eyebrow }}</p>
    @endif
    <h1 class="display-title">{{ $title }}</h1>
    @if ($lead)
        <p class="lead">{{ $lead }}</p>
    @endif
    @if ($updatedAt ?? null)
        <p class="page-intro__date">{{ __('pages.updated_at', ['date' => $updatedAt->isoFormat('LL')]) }}</p>
    @endif
</header>
