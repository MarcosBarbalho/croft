{{-- Montagem de um quadro: só combinações que o motor calcula, com prévia. --}}
@php
    use App\Support\Reports\Block;
@endphp
<aside class="tdash-card tdash-builder" wire:key="builder-{{ is_string($draft['id'] ?? null) ? $draft['id'] : 'new' }}" x-data x-init="$el.scrollIntoView({ block: 'nearest' })" aria-label="{{ __('reports.builder.title') }}">
    <div class="tdash-head"><h2>{{ ($draft['id'] ?? null) === null ? __('reports.builder.title') : __('reports.builder.edit') }}</h2></div>
    <label class="tdash-field">{{ __('reports.builder.metric') }}
        <select wire:model.live="draft.metric">
            @foreach (\App\Enums\ReportMetric::cases() as $metric)
                <option value="{{ $metric->value }}">{{ $metric->getLabel() }}</option>
            @endforeach
        </select>
    </label>
    <label class="tdash-field">{{ __('reports.builder.format') }}
        <select wire:model.live="draft.format">
            @foreach (Block::FORMATS as $format)
                <option value="{{ $format }}">{{ __("reports.builder.formats.{$format}") }}</option>
            @endforeach
        </select>
    </label>
    @if (($draft['format'] ?? null) !== 'number')
        <label class="tdash-field">{{ __('reports.builder.split') }}
            <select wire:model.live="draft.split">
                @foreach ($splits as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <div class="tdash-field">{{ __('reports.builder.filters') }}
        <div class="tdash-filters">@include('filament.dashboard.filter-menus', ['options' => $draftOptions, 'active' => $draftFilters, 'action' => 'toggleDraftFilter'])</div>
    </div>
    <label class="tdash-field">{{ __('reports.builder.name') }}
        <input type="text" wire:model.live.debounce.400ms="draft.title" maxlength="{{ Block::MAX_TITLE_LENGTH }}" placeholder="{{ $draftBlock?->autoTitle() }}">
    </label>
    <div class="tdash-preview">
        <p class="tdash-help">{{ __('reports.builder.preview') }}</p>
        @if ($draftBlock !== null)
            <h3>{{ $draftBlock->title() }}</h3>
            @include('filament.dashboard.blocks.report', ['block' => $draftBlock, ...$draftData])
        @else
            <p class="tdash-empty">{{ __('reports.builder.invalid') }}</p>
        @endif
    </div>
    @error('block') <p class="tdash-bad" role="alert">{{ $message }}</p> @enderror
    <div class="tdash-actions">
        <button type="button" class="tdash-btn tdash-btn--primary" wire:click="saveBlock" @disabled($draftBlock === null)>{{ ($draft['id'] ?? null) === null ? __('reports.builder.create') : __('reports.builder.save') }}</button>
        <button type="button" class="tdash-btn" wire:click="$set('draft', null)">{{ __('reports.customize.cancel') }}</button>
    </div>
</aside>
