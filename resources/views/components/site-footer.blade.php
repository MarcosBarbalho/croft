@inject('appearance', 'App\Settings\AppearanceSettings')
@inject('contact', 'App\Settings\ContactSettings')
@inject('layout', 'App\Settings\LayoutSettings')

@if ($layout->final_cta_visible && ! request()->routeIs('contact'))
    {{-- Bloco final de contato (global): título grande, botão e email. --}}
    <section class="final-cta">
        <div class="container final-cta__inner">
            <p class="eyebrow">{{ $layout->final_cta_eyebrow }}</p>
            <p class="final-cta__title" data-line="after">{{ $layout->final_cta_title }}</p>
            <div class="final-cta__actions">
                <a class="button button--large" href="{{ route('contact') }}">{{ $layout->final_cta_button }}</a>
                @if ($contact->email)
                    <a class="final-cta__email" href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>
                @endif
            </div>
        </div>
    </section>
@endif

<footer class="site-footer">
    <div class="container site-footer__inner">
        <div class="site-footer__brand">
            <p class="site-footer__title">{{ $appearance->site_name }}</p>
            @if ($contact->email)
                <a class="site-footer__email" href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>
            @endif
            @if ($layout->footer_note)
                <p>{{ $layout->footer_note }}</p>
            @endif
        </div>

        <x-social-links :links="$contact->visibleSocialLinks()" />

        <div class="site-footer__meta">
            <ul class="site-footer__links">
                @if ($contact->client_area_url)
                    <li><a href="{{ $contact->client_area_url }}" rel="noopener">{{ __('site.footer.client_area') }} <span aria-hidden="true">↗</span></a></li>
                @endif
                <li><a href="{{ route('privacy') }}">{{ __('site.nav.privacy') }}</a></li>
            </ul>
            <p>&copy; {{ now()->year }} {{ $appearance->site_name }}</p>
        </div>
    </div>
</footer>
