{{-- Portfólio: mosaico orgânico em linhas de três (destaque, trio, destaque espelhado). --}}
@php
    $header = $sections['header'];
    $total = $counts->sum();
    $range = $years?->first ? ($years->first === $years->last ? (string) $years->first : "{$years->first}–{$years->last}") : null;
    $isFirstPage = $projects->onFirstPage() && ! $category;
@endphp

<x-layouts.app :title="$header->data['title']" :description="$header->data['intro'] ?? null">
    @include($header->view, [...$header->data, 'count' => $total ? trans_choice('pages.projects.count', $total) : null, 'range' => $range])

    @if ($total > 0)
        <nav class="filter-pills container" aria-label="{{ __('pages.projects.filter_label') }}">
            <a class="filter-pill" href="{{ route('projects.index') }}" @if (! $category) aria-current="page" @endif>
                {{ __('pages.projects.all') }} <span class="filter-pill__count">{{ $total }}</span>
            </a>
            @foreach (App\Enums\ProjectCategory::cases() as $option)
                @if ($counts->get($option->value))
                    <a class="filter-pill" href="{{ route('projects.index', ['categoria' => $option->value]) }}" @if ($category === $option) aria-current="page" @endif>
                        {{ $option->getLabel() }} <span class="filter-pill__count">{{ $counts->get($option->value) }}</span>
                    </a>
                @endif
            @endforeach
        </nav>
    @endif

    <section class="container section-block">
        @forelse ($projects->chunk(3) as $row)
            @php $pattern = ['feature', 'trio', 'feature-mirror'][$loop->index % 3]; @endphp
            <div class="project-row project-row--{{ $pattern }}" @if ($loop->index % 2 === 0) data-line="{{ $loop->index % 3 === 2 ? 'right' : 'left' }}" @endif>
                @foreach ($row->values() as $project)
                    @if ($pattern === 'trio')
                        <x-project-card :project="$project" />
                    @else
                        <x-project-tile :project="$project" :size="$loop->first ? 'main' : 'small'" :latest="$isFirstPage && $loop->parent->first && $loop->first" />
                    @endif
                @endforeach
            </div>
        @empty
            <p class="placeholder">{{ __('pages.projects.empty') }}</p>
        @endforelse

        <x-pagination :paginator="$projects" />
    </section>

    @isset($sections['listing_cta'])
        @include($sections['listing_cta']->view, $sections['listing_cta']->data)
    @endisset
</x-layouts.app>
