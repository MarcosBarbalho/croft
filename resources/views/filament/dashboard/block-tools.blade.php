{{-- Controles de um quadro no modo Personalizar. --}}
<div class="tdash-tools">
    <span class="tdash-handle" x-sortable-handle title="{{ __('reports.customize.drag') }}" aria-hidden="true">⠿</span>
    <button type="button" wire:click="moveBlock('{{ $block->id }}', -1)" aria-label="{{ __('reports.customize.earlier', ['name' => $block->title()]) }}" @disabled($isFirst)>←</button>
    <button type="button" wire:click="moveBlock('{{ $block->id }}', 1)" aria-label="{{ __('reports.customize.later', ['name' => $block->title()]) }}" @disabled($isLast)>→</button>
    <select wire:change="resizeBlock('{{ $block->id }}', $event.target.value)" aria-label="{{ __('reports.customize.width', ['name' => $block->title()]) }}">
        @foreach (\App\Support\Reports\Block::SIZES as $size)
            <option value="{{ $size }}" @selected($size === $block->size)>{{ __("reports.customize.sizes.{$size}") }}</option>
        @endforeach
    </select>
    @if ($block->view === null)
        <button type="button" wire:click="editBlock('{{ $block->id }}')">{{ __('reports.customize.edit') }}</button>
    @endif
    <button type="button" wire:click="toggleBlock('{{ $block->id }}')">{{ __('reports.customize.hide') }}</button>
    @if ($block->isCustom())
        <span x-data="{ asking: false }">
            <button type="button" x-show="! asking" x-on:click="asking = true">{{ __('reports.customize.delete') }}</button>
            <button type="button" class="tdash-bad" x-show="asking" x-cloak x-on:click="$wire.deleteBlock('{{ $block->id }}')" x-on:click.outside="asking = false">{{ __('reports.customize.delete_confirm') }}</button>
        </span>
    @endif
</div>
