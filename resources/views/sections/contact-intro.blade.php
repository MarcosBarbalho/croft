<div class="contact-intro">
    @if ($eyebrow)
        <p class="eyebrow">{{ $eyebrow }}</p>
    @endif
    <h1 class="display-title">{{ $title }}</h1>
    @if ($lead)
        <p class="lead">{{ $lead }}</p>
    @endif

    @if ($response_time || $email || $socialLinks)
        <div class="contact-intro__details">
            @if ($response_time)
                <p class="status-dot">{{ $response_time }}</p>
            @endif
            @if ($email)
                <a class="contact-intro__email" href="mailto:{{ $email }}">{{ $email }}</a>
            @endif
            <x-social-links :links="$socialLinks" />
        </div>
    @endif
</div>
