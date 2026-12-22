{{-- Menus de filtro. $action: método que recebe (chave, valor). --}}
@php
    use App\Support\Reports\ReportFilters;
    $answers = array_filter($options, fn ($key) => str_starts_with($key, ReportFilters::ANSWER), ARRAY_FILTER_USE_KEY);
    $groups = [];
    foreach (array_diff_key($options, $answers) as $key => $filter) {
        $groups[$key] = ['label' => $filter['label'], 'filters' => [$key => $filter]];
    }
    if ($answers !== []) {
        $groups['answers'] = ['label' => __('reports.filters.answers'), 'filters' => $answers];
    }
@endphp
@foreach ($groups as $group => $menu)
    @php $count = array_sum(array_map(fn ($key) => count($active[$key] ?? []), array_keys($menu['filters']))); @endphp
    <div class="tdash-filter" wire:key="{{ $action }}-{{ $group }}" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
        <button type="button" class="tdash-chip" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-expanded="false" @if ($count > 0) data-active @endif>
            {{ $menu['label'] }}@if ($count > 0) ({{ $count }})@endif <span aria-hidden="true">▾</span>
        </button>
        <div class="tdash-menu" x-show="open" x-cloak>
            @foreach ($menu['filters'] as $key => $filter)
                <div wire:key="{{ $action }}-options-{{ $key }}" x-data="{ shown: @js($group !== 'answers' || isset($active[$key])) }">
                    @if ($group === 'answers')
                        <button type="button" class="tdash-menu__title" x-on:click="shown = ! shown" x-bind:aria-expanded="shown">{{ $filter['label'] }} <span aria-hidden="true">▾</span></button>
                    @endif
                    <div x-show="shown">
                        @forelse ($filter['options'] as $value => $label)
                            <label class="tdash-menu__item" wire:key="{{ $action }}-{{ $key }}-{{ md5($value) }}">
                                <input type="checkbox" x-bind:checked="@js(in_array((string) $value, $active[$key] ?? [], true))" wire:change="{{ $action }}(@js($key), @js((string) $value))">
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
