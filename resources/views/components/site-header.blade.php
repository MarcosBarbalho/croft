{{-- Itens do menu: ordem fixa no código, nomes e páginas ligadas vêm do painel. --}}
@inject('layout', 'App\Settings\LayoutSettings')
@inject('appearance', 'App\Settings\AppearanceSettings')

{{-- "is-scrolled": usado no cabeçalho transparente (sobre a foto) para ganhar fundo ao rolar. --}}
<header class="site-header" x-data="{ scrolled: false }" x-init="scrolled = scrollY > 24" @scroll.window.throttle.100ms="scrolled = scrollY > 24" :class="{ 'is-scrolled': scrolled }">
    <div class="container site-header__inner">
        <a class="site-header__brand" href="{{ route('home') }}">
            @if ($appearance->logo)
                <img class="site-header__logo" src="{{ Storage::disk('public')->url($appearance->logo) }}" alt="{{ $appearance->site_name }}">
            @else
                {{ $appearance->site_name }}
            @endif
        </a>

        <nav
            class="site-nav"
            aria-label="{{ __('site.nav.label') }}"
            x-data="siteNav"
            x-trap.inert.noscroll="open"
            @keydown.escape.window="close()"
            @resize.window.debounce.150ms="closeOnDesktop()"
        >
            <button
                type="button"
                class="site-nav__toggle"
                data-test="nav-toggle"
                aria-controls="site-nav-menu"
                :aria-expanded="open.toString()"
                aria-expanded="false"
                @click="toggle()"
            >
                <span class="visually-hidden">{{ __('site.nav.toggle') }}</span>
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                    <path x-show="!open" d="M4 8h16M4 16h16" />
                    <path x-show="open" x-cloak d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>

            {{-- No mobile vira painel em tela cheia; com ele aberto, o foco fica no <nav> (botão + painel). --}}
            <div id="site-nav-menu" class="site-nav__menu" :class="{ 'is-open': open }">
                <ul class="site-nav__list">
                    @foreach ($layout->navigation() as $item)
                        <li>
                            <a
                                @class(['site-nav__link', 'site-nav__link--cta' => $item['cta']])
                                href="{{ route($item['route']) }}"
                                @if (request()->routeIs($item['active'])) aria-current="page" @endif
                            >{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </nav>
    </div>
</header>
