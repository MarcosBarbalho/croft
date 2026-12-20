{{-- Aviso de contraste: informa, não bloqueia. --}}
@if (count($warnings) > 0)
    <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning" :heading="__('settings.appearance.contrast_title')">
        <ul style="display: grid; gap: .25rem; font-size: .875rem; list-style: disc; padding-left: 1.25rem">
            @foreach ($warnings as $warning)
                <li>{{ $warning }}</li>
            @endforeach
        </ul>
    </x-filament::section>
@endif
