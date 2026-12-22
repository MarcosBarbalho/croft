<div class="tdash">
    @if ($data['attention'] !== [])
        <section class="tdash-attention" aria-label="{{ __('reports.attention.title') }}">
            @foreach ($data['attention'] as $item)
                <div class="tdash-attention__item">
                    <a href="{{ $item['url'] }}">
                        <span class="tdash-attention__value">{{ $item['value'] }}</span>
                        <span class="tdash-attention__text">{{ $item['label'] }}<span class="tdash-help" style="display: block">{{ $item['help'] }}</span></span>
                        <span class="tdash-link">{{ $item['action'] }} →</span>
                    </a>
                    <x-dashboard.info :title="$item['value'].' '.$item['label']" :info="__('dashboard-info.attention.'.$item['key'], ['days' => \App\Models\FormSubmission::STALLED_DAYS])" />
                </div>
            @endforeach
        </section>
    @endif

    <div class="tdash-grid tdash-kpis tdash-kpis--six">
        @foreach ($data['kpis'] as $item)
            <x-dashboard.kpi :kpi="$item['kpi']" :series="$item['series']" :ignored="$item['ignored']" />
        @endforeach
    </div>

    <div class="{{ $editing && $draft !== null ? 'tdash-work' : '' }}">
        @if ($editing && $draft !== null)
            @include('filament.dashboard.builder')
        @endif
        <div class="tdash-blocks" wire:key="blocks-{{ $editing ? 'editing' : 'viewing' }}" @if ($editing) x-data x-sortable x-on:end.stop="$wire.reorder($event.target.sortable.toArray())" @endif>
            @foreach ($data['blocks'] as ['block' => $block, 'data' => $content, 'ignored' => $ignored])
                <section class="tdash-card tdash-b-{{ $block->size }}" wire:key="block-{{ $block->id }}" @if ($editing) x-sortable-item="{{ $block->id }}" @endif>
                    @if ($editing)
                        @include('filament.dashboard.block-tools', ['isFirst' => $loop->first, 'isLast' => $loop->last])
                    @endif
                    <div>
                        <div class="tdash-head">
                            <x-dashboard.heading :title="$block->title()" :info="$block->info()" />
                            @if ($block->id === 'latest')
                                <a class="tdash-link" href="{{ \App\Filament\Resources\FormSubmissions\FormSubmissionResource::getUrl() }}">{{ __('reports.overview.see_all') }} →</a>
                            @endif
                        </div>
                        @if (\Illuminate\Support\Facades\Lang::has("reports.blocks.help.{$block->id}"))
                            <p class="tdash-help">{{ __("reports.blocks.help.{$block->id}") }}</p>
                        @endif
                        @if ($ignored)
                            <p class="tdash-help tdash-ignored">{{ $ignored }}</p>
                        @endif
                    </div>
                    @include('filament.dashboard.blocks.'.($block->view ?? 'report'), ['block' => $block, ...$content])
                </section>
            @endforeach
        </div>
    </div>
</div>
