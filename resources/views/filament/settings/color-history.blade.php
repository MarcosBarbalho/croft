{{-- Histórico de cores: cada combinação que já esteve no ar, com o botão "Usar". --}}
<div style="display: grid; gap: .5rem">
    @forelse ($palettes as $index => $palette)
        @php
            $isLive = $palette['colors'] === $liveColors;
            $isDefault = \App\Settings\ColorHistorySettings::isDefault($palette['colors']);
            $isInForm = $palette['colors'] === $formColors;
            $savedAt = \Illuminate\Support\Carbon::parse($palette['saved_at'])->timezone(config('app.timezone'));
        @endphp

        <div
            wire:key="palette-{{ $index }}"
            style="display: flex; align-items: center; gap: .75rem; padding: .625rem .75rem; border-radius: .75rem; border: 1px solid {{ $isInForm ? 'var(--primary-500)' : 'rgb(127 127 127 / .25)' }}"
        >
            <span style="display: inline-flex; flex-shrink: 0; border-radius: 999px; overflow: hidden; border: 1px solid rgb(127 127 127 / .35)" aria-hidden="true">
                @foreach ($palette['colors'] as $color)
                    <span style="display: block; width: 1rem; height: 1.5rem; background: {{ $color }}"></span>
                @endforeach
            </span>

            <span style="display: grid; min-width: 0; flex: 1; font-size: .875rem; line-height: 1.3">
                <span style="font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap">
                    {{ $palette['name'] ?? __('settings.appearance.history_unnamed') }}
                </span>
                <span style="opacity: .7; font-size: .75rem">{{ $savedAt->format('d/m/Y H:i') }}</span>
            </span>

            @if ($isDefault)
                <x-filament::badge color="gray" size="sm">{{ __('settings.appearance.history_default') }}</x-filament::badge>
            @endif

            @if ($isLive)
                <x-filament::badge color="success" size="sm">{{ __('settings.appearance.history_live') }}</x-filament::badge>
            @endif

            @unless ($isInForm)
                <x-filament::button size="sm" color="gray" wire:click="usePalette({{ $index }})">
                    {{ __('settings.appearance.history_use') }}
                </x-filament::button>
            @endunless

            {{-- A padrão e a que está no ar não saem do histórico. --}}
            @unless ($isLive || $isDefault)
                <x-filament::icon-button
                    icon="heroicon-o-trash"
                    color="danger"
                    size="sm"
                    :label="__('settings.appearance.history_remove')"
                    :tooltip="__('settings.appearance.history_remove')"
                    wire:click="removePalette({{ $index }})"
                    wire:confirm="{{ __('settings.appearance.history_remove_confirm') }}"
                />
            @endunless
        </div>
    @empty
        <p style="font-size: .875rem; opacity: .7">{{ __('settings.appearance.history_empty') }}</p>
    @endforelse
</div>
