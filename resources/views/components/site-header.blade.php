@php
    // Itens fixos da navegação (estrutura definida no código).
    $items = [
        ['route' => 'home', 'active' => 'home', 'label' => __('site.nav.home')],
        ['route' => 'projects.index', 'active' => 'projects.*', 'label' => __('site.nav.projects')],
        ['route' => 'posts.index', 'active' => 'posts.*', 'label' => __('site.nav.blog')],
        ['route' => 'about', 'active' => 'about', 'label' => __('site.nav.about')],
        ['route' => 'contact', 'active' => 'contact', 'label' => __('site.nav.contact')],
    ];
@endphp

<header class="site-header">
    <div class="container site-header__inner">
        <a class="site-header__brand" href="{{ route('home') }}">{{ config('app.name') }}</a>

        <nav class="site-nav" aria-label="{{ __('site.nav.label') }}" x-data="siteNav" @keydown.escape.window="close()">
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
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path x-show="!open" d="M4 7h16M4 12h16M4 17h16" />
                    <path x-show="open" x-cloak d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>

            <div id="site-nav-menu" class="site-nav__menu" x-show="open" x-cloak @click.outside="close()">
                <ul class="site-nav__list">
                    @foreach ($items as $item)
                        <li>
                            <a
                                class="site-nav__link"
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
