{{-- Ícone de informação de um card: abre a explicação da métrica. O popover nativo fica
     acima de tudo (cards cortam o que transborda) e fecha com Esc ou clique fora. --}}
@props(['title', 'info'])
@php
    $id = 'info-'.substr(md5($title.json_encode($info)), 0, 12);
@endphp
<span class="tdash-info" wire:key="{{ $id }}" x-data="{
    place(event) {
        if (event.newState !== 'open') { return; }
        const button = this.$refs.button.getBoundingClientRect();
        const panel = this.$refs.panel;
        const below = button.bottom + 8;
        const above = button.top - 8 - panel.offsetHeight;
        const top = below + panel.offsetHeight > window.innerHeight - 8 && above >= 8 ? above : Math.min(below, window.innerHeight - 8 - panel.offsetHeight);
        panel.style.top = `${Math.max(8, top)}px`;
        panel.style.left = `${Math.max(8, Math.min(button.left - 16, document.documentElement.clientWidth - panel.offsetWidth - 8))}px`;
    },
}" x-on:scroll.window="$refs.panel.matches(':popover-open') && $refs.panel.hidePopover()">
    <button class="tdash-info__button" type="button" x-ref="button" popovertarget="{{ $id }}" aria-label="{{ __('dashboard-info.open', ['title' => $title]) }}" title="{{ __('dashboard-info.open', ['title' => $title]) }}">
        <x-heroicon-o-information-circle aria-hidden="true" />
    </button>
    <div class="tdash-info__panel" id="{{ $id }}" x-ref="panel" popover role="dialog" aria-label="{{ $title }}" wire:ignore x-on:toggle="place($event)">
        <div class="tdash-info__head">
            <strong>{{ $title }}</strong>
            <button type="button" popovertarget="{{ $id }}" popovertargetaction="hide" aria-label="{{ __('dashboard-info.close') }}">×</button>
        </div>
        <dl>
            @foreach ($info as $section => $text)
                <dt>{{ __("dashboard-info.sections.{$section}") }}</dt>
                <dd>{{ $text }}</dd>
            @endforeach
        </dl>
    </div>
</span>
