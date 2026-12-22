{{-- Barra do modo Personalizar. As mudanças são salvas na hora. --}}
<div class="tdash-editbar">
    <div>
        <strong>{{ __('reports.customize.title') }}</strong>
        <p class="tdash-help">{{ __('reports.customize.help') }}</p>
    </div>
    <div class="tdash-actions" x-data="{ asking: false }">
        <button type="button" class="tdash-btn" data-test="new-block" wire:click="newBlock">+ {{ __('reports.customize.new') }}</button>
        <button type="button" class="tdash-btn" x-show="! asking" x-on:click="asking = true">{{ __('reports.customize.reset') }}</button>
        <span class="tdash-actions" x-show="asking" x-cloak role="alert">
            {{ __('reports.customize.reset_confirm') }}
            <button type="button" class="tdash-btn" x-on:click="asking = false; $wire.resetBlocks()">{{ __('reports.customize.reset_yes') }}</button>
            <button type="button" class="tdash-btn" x-on:click="asking = false">{{ __('reports.customize.cancel') }}</button>
        </span>
        <button type="button" class="tdash-btn tdash-btn--primary" wire:click="$set('editing', false)">{{ __('reports.customize.done') }}</button>
    </div>
</div>
@if ($hiddenBlocks !== [])
    <div class="tdash-filters">
        <span class="tdash-help">{{ __('reports.customize.hidden') }}</span>
        @foreach ($hiddenBlocks as $block)
            <button type="button" class="tdash-chip" wire:key="hidden-{{ $block->id }}" wire:click="toggleBlock('{{ $block->id }}')" aria-label="{{ __('reports.customize.show', ['name' => $block->title()]) }}">+ {{ $block->title() }}</button>
        @endforeach
    </div>
@endif
