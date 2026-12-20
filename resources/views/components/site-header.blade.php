@php
    // Itens fixos da navegação (estrutura definida no código). "Contato" vira botão no desktop.
    $items = [
        ['route' => 'home', 'active' => 'home', 'label' => __('site.nav.home')],
        ['route' => 'projects.index', 'active' => 'projects.*', 'label' => __('site.nav.projects')],
        ['route' => 'posts.index', 'active' => 'posts.*', 'label' => __('site.nav.blog')],
        ['route' => 'about', 'active' => 'about', 'label' => __('site.nav.about')],
        ['route' => 'contact', 'active' => 'contact', 'label' => __('site.nav.contact'), 'cta' => true],
    ];
@endphp

<header class="site-header">
    <div class="container site-header__inner">
        <a class="site-header__brand" href="{{ route('home') }}">{{ config('app.name') }}</a>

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
                    @foreach ($items as $item)
                        <li>
                            <a
                                @class(['site-nav__link', 'site-nav__link--cta' => $item['cta'] ?? false])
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
