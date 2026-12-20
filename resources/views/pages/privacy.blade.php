{{-- Política de privacidade: textos do painel (Páginas → Privacidade). --}}
<x-layouts.app :title="$sections['header']->data['title'] ?? null" :description="$sections['header']->data['lead'] ?? null">
    <div class="legal-layout container">
        <div class="legal-layout__header">
            @include($sections['header']->view, [...$sections['header']->data, 'updatedAt' => $updatedAt])
        </div>

        @include($sections['content']->view, $sections['content']->data)

        @isset($sections['questions'])
            <div class="legal-layout__footer">
                @include($sections['questions']->view, $sections['questions']->data)
            </div>
        @endisset
    </div>
</x-layouts.app>
