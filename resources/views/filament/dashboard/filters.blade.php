{{-- Filtros da visão geral e buscas salvas do usuário. --}}
@php
    use App\Support\Reports\ReportFilters;
    $answers = array_filter($filterOptions, fn ($key) => str_starts_with($key, ReportFilters::ANSWER), ARRAY_FILTER_USE_KEY);
    $groups = array_map(fn ($key, $filter) => ['label' => $filter['label'], 'filters' => [$key => $filter]], array_keys(array_diff_key($filterOptions, $answers)), array_diff_key($filterOptions, $answers));
    if ($answers !== []) {
        $groups[] = ['label' => __('reports.filters.answers'), 'filters' => $answers];
    }
@endphp
<div class="tdash-filters">
    @foreach ($groups as $i => $group)
        @php $count = array_sum(array_map(fn ($key) => count($activeFilters[$key] ?? []), array_keys($group['filters']))); @endphp
        <div class="tdash-filter" wire:key="filter-{{ $i }}" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
            <button type="button" class="tdash-chip" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-expanded="false" @if ($count > 0) data-active @endif>
                {{ $group['label'] }}@if ($count > 0) ({{ $count }})@endif <span aria-hidden="true">▾</span>
            </button>
            <div class="tdash-menu" x-show="open" x-cloak>
                @foreach ($group['filters'] as $key => $filter)
                    @php $isNested = count($group['filters']) > 1; @endphp
                    <div wire:key="options-{{ $key }}" x-data="{ shown: @js(! $isNested || isset($activeFilters[$key])) }">
                    @if ($isNested)
                        <button type="button" class="tdash-menu__title" x-on:click="shown = ! shown" x-bind:aria-expanded="shown">{{ $filter['label'] }} <span aria-hidden="true">▾</span></button>
                    @endif
                    <div x-show="shown">
                    @forelse ($filter['options'] as $value => $label)
                        <label class="tdash-menu__item" wire:key="{{ $key }}-{{ md5($value) }}">
                            <input type="checkbox" @checked(in_array((string) $value, $activeFilters[$key] ?? [], true)) wire:change="toggleFilter(@js($key), @js((string) $value))">
                            <span>{{ $label }}</span>
                        </label>
                    @empty
                        <p class="tdash-help">{{ __('reports.filters.no_options') }}</p>
                    @endforelse
                    </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    @foreach ($searches as $i => $search)
        @if ($loop->first)
            <span class="tdash-filters__sep" aria-hidden="true"></span>
            <span class="tdash-help">{{ __('reports.searches.title') }}</span>
        @endif
        <span class="tdash-chip tdash-chip--saved" wire:key="search-{{ md5($search['name']) }}" @if ($search['filters'] === $activeFilters) data-active @endif>
            <button type="button" wire:click="applySearch({{ $i }})" aria-pressed="{{ $search['filters'] === $activeFilters ? 'true' : 'false' }}">{{ $search['name'] }}</button>
            <button type="button" wire:click="deleteSearch({{ $i }})" aria-label="{{ __('reports.searches.delete', ['name' => $search['name']]) }}">×</button>
        </span>
    @endforeach
</div>

@if ($activeFilters !== [])
    <div class="tdash-filters">
        @foreach ($activeFilters as $key => $values)
            @foreach ($values as $value)
                @php $text = ReportFilters::label($key).': '.\App\Support\Reports\Reports::filterLabels([$key => [$value]])[0]; @endphp
                <button type="button" class="tdash-chip" data-active wire:key="active-{{ md5($key.$value) }}" wire:click="toggleFilter(@js($key), @js($value))" aria-label="{{ __('reports.filters.remove', ['filter' => $text]) }}">{{ $text }} <span aria-hidden="true">×</span></button>
            @endforeach
        @endforeach
        <button type="button" class="tdash-link" wire:click="clearFilters">{{ __('reports.filters.clear') }}</button>
        <form class="tdash-save" x-data="{ name: '' }" x-on:submit.prevent="$wire.saveSearch(name).then(() => name = '')">
            <input type="text" x-model="name" maxlength="{{ \App\Models\DashboardPreference::MAX_NAME_LENGTH }}" required placeholder="{{ __('reports.searches.name') }}" aria-label="{{ __('reports.searches.name') }}">
            <button type="submit" class="tdash-link">{{ __('reports.searches.save') }}</button>
        </form>
        @error('search') <span class="tdash-bad" role="alert">{{ $message }}</span> @enderror
    </div>
@endif
