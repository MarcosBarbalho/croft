{{-- Dados de contato provisórios: passam a vir das settings no passo 7. --}}
<footer class="site-footer">
    <div class="container">
        <div class="site-footer__grid">
            <div>
                <p class="site-footer__title">{{ config('app.name') }}</p>
                <p>{{ __('site.meta.default_description') }}</p>
            </div>

            <div>
                <p class="site-footer__title">{{ __('site.footer.navigation') }}</p>
                <ul class="site-footer__list">
                    <li><a href="{{ route('projects.index') }}">{{ __('site.nav.projects') }}</a></li>
                    <li><a href="{{ route('posts.index') }}">{{ __('site.nav.blog') }}</a></li>
                    <li><a href="{{ route('about') }}">{{ __('site.nav.about') }}</a></li>
                    <li><a href="{{ route('contact') }}">{{ __('site.nav.contact') }}</a></li>
                </ul>
            </div>

            <div>
                <p class="site-footer__title">{{ __('site.footer.contact') }}</p>
                <p>{{ __('site.footer.contact_placeholder') }}</p>
            </div>
        </div>

        <div class="site-footer__bottom">
            <p>
                &copy; {{ now()->year }} {{ config('app.name') }} ·
                <a href="{{ route('privacy') }}">{{ __('site.nav.privacy') }}</a>
            </p>
        </div>
    </div>
</footer>
