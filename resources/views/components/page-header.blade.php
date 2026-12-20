@props(['title', 'lead' => null])

<header class="page-header container">
    <h1>{{ $title }}</h1>
    @if ($lead)
        <p class="page-header__lead">{{ $lead }}</p>
    @endif
</header>
