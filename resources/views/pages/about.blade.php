{{-- Sobre: seções do painel (Páginas → Sobre), na ordem fixa do código. --}}
@inject('layout', 'App\Settings\LayoutSettings')

<x-layouts.app :title="$layout->nav_about" :description="$sections['hero']->data['lead'] ?? null">
    @foreach ($sections as $section)
        @include($section->view, $section->data)
    @endforeach
</x-layouts.app>
