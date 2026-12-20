@inject('appearance', 'App\Settings\AppearanceSettings')
@inject('contact', 'App\Settings\ContactSettings')
@inject('layout', 'App\Settings\LayoutSettings')

<footer class="site-footer">
    <div class="container">
        @if ($layout->final_cta_visible && ! request()->routeIs('contact'))
            <a class="final-cta" href="{{ route('contact') }}">
                <span class="eyebrow">{{ $layout->final_cta_eyebrow }}</span>
                <span class="final-cta__title">{{ $layout->final_cta_title }}</span>
                <span class="button">{{ $layout->final_cta_button }} <span aria-hidden="true">&rarr;</span></span>
            </a>
        @endif

        <div class="site-footer__grid">
            <div>
                <p class="site-footer__title">{{ $appearance->site_name }}</p>
                @if ($layout->footer_note)
                    <p>{{ $layout->footer_note }}</p>
                @endif
            </div>

            <div class="site-footer__contact">
                @if ($contact->email)
                    <a class="site-footer__email" href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>
                @endif
                <x-social-links :links="$contact->visibleSocialLinks()" />
            </div>
        </div>

        <div class="site-footer__bottom">
            <p>&copy; {{ now()->year }} {{ $appearance->site_name }}</p>
            <ul class="site-footer__links">
                @if ($contact->client_area_url)
                    <li><a href="{{ $contact->client_area_url }}" rel="noopener">{{ __('site.footer.client_area') }}</a></li>
                @endif
                <li><a href="{{ route('privacy') }}">{{ __('site.nav.privacy') }}</a></li>
            </ul>
        </div>
    </div>
</footer>
