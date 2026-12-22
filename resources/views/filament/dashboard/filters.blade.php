{{-- Filtros da visão geral e buscas salvas do usuário. --}}
@php
    use App\Support\Reports\ReportFilters;
@endphp
<div class="tdash-filters">
    @include('filament.dashboard.filter-menus', ['options' => $filterOptions, 'active' => $activeFilters, 'action' => 'toggleFilter'])

    @foreach ($searches as $search)
        @if ($loop->first)
            <span class="tdash-filters__sep" aria-hidden="true"></span>
            <span class="tdash-help">{{ __('reports.searches.title') }}</span>
        @endif
        <span class="tdash-chip tdash-chip--saved" wire:key="search-{{ md5($search['name']) }}" @if ($search['filters'] === $activeFilters) data-active @endif>
            <button type="button" wire:click="applySearch(@js($search['name']))" aria-pressed="{{ $search['filters'] === $activeFilters ? 'true' : 'false' }}">{{ $search['name'] }}</button>
            <button type="button" wire:click="deleteSearch(@js($search['name']))" aria-label="{{ __('reports.searches.delete', ['name' => $search['name']]) }}">×</button>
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
