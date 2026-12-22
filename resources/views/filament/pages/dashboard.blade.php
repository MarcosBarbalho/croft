<x-filament-panels::page>
    @include('filament.dashboard.styles')

    <div class="tdash">
        <div class="tdash-bar">
            <div class="tdash-seg" role="group" aria-label="{{ __('reports.title') }}">
                @foreach (['7d', '30d', '90d', '12m', 'custom'] as $preset)
                    <button type="button" wire:click="setPeriod('{{ $preset }}')" aria-pressed="{{ $period === $preset ? 'true' : 'false' }}">{{ __("reports.periods.{$preset}") }}</button>
                @endforeach
            </div>
            @if ($period === 'custom')
                <div class="tdash-dates">
                    <label>{{ __('reports.from') }} <input type="date" wire:model.live="from" max="{{ now()->toDateString() }}"></label>
                    <label>{{ __('reports.until') }} <input type="date" wire:model.live="until" max="{{ now()->toDateString() }}"></label>
                </div>
            @endif
            @if ($activeTab === 'overview' && ! $editing)
                <button type="button" class="tdash-btn" style="order: 1" wire:click="$set('editing', true)">{{ __('reports.customize.start') }}</button>
            @endif
            <span class="tdash-help" style="margin-inline-start: auto">{{ $range->from->format('d/m/Y') }} – {{ $range->until->format('d/m/Y') }}</span>
        </div>

        <div class="tdash-tabs" role="tablist">
            @foreach (\App\Filament\Pages\Dashboard::TABS as $tab)
                <button type="button" role="tab" class="tdash-tab" wire:click="setTab('{{ $tab }}')" aria-selected="{{ $activeTab === $tab ? 'true' : 'false' }}">{{ __("reports.tabs.{$tab}") }}</button>
            @endforeach
        </div>

        @if ($activeTab === 'overview')
            @if ($editing)
                @include('filament.dashboard.customize')
            @endif
            <div class="tdash-filter-area">@include('filament.dashboard.filters')</div>
        @endif

        <div wire:loading.delay.class="opacity-50" role="tabpanel">
            @include("filament.dashboard.{$activeTab}", ['data' => $data, 'range' => $range])
        </div>
    </div>
</x-filament-panels::page>
