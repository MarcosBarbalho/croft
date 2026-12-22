@php
    use App\Support\Reports\Format;
    $maxVisitors = max(array_column($data['sources'], 'visitors') ?: [0]);
    $maxViews = max(array_column($data['pages'], 'views') ?: [0]);
    $deviceTotal = array_sum(array_column($data['devices'], 'value'));
    $devices = array_map(fn ($row) => [...$row, 'value' => $deviceTotal > 0 ? $row['value'] / $deviceTotal : 0], $data['devices']);
@endphp
<div class="tdash">
    <section class="tdash-card tdash-card--flush">
        <div class="tdash-head"><div><x-dashboard.heading :title="__('reports.traffic.sources')" :info="__('dashboard-info.blocks.sources')" /><p class="tdash-help">{{ __('reports.traffic.sources_help') }}</p></div></div>
        <div class="tdash-scroll"><table class="tdash-table">
            <thead><tr><th>{{ __('reports.dimensions.source') }}</th><th class="tdash-num">{{ __('reports.metrics.visitors') }}</th><th style="width: 28%"><span class="sr-only-dash">%</span></th><th class="tdash-num">{{ __('reports.metrics.submissions') }}</th><th class="tdash-num">{{ __('reports.metrics.conversion') }}</th><th class="tdash-num">{{ __('reports.metrics.closed') }}</th></tr></thead>
            <tbody>
                @foreach ($data['sources'] as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td class="tdash-num">{{ Format::value($row['visitors'], 'count') }}</td>
                        <td><div class="tdash-inline-bar"><span style="width: {{ $maxVisitors > 0 ? round(100 * $row['visitors'] / $maxVisitors, 1) : 0 }}%"></span></div></td>
                        <td class="tdash-num">{{ $row['submissions'] }}</td>
                        <td class="tdash-num">{{ Format::percent($row['conversion']) }}</td>
                        <td class="tdash-num">{{ $row['closed'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    </section>

    <div class="tdash-grid tdash-11">
        <section class="tdash-card" x-data="{ show: 'visits' }">
            <div class="tdash-head">
                <x-dashboard.heading :title="__('reports.traffic.heatmap')" :info="__('dashboard-info.traffic.heatmap')" />
                <div class="tdash-seg">
                    <button type="button" x-on:click="show = 'visits'" x-bind:aria-pressed="show === 'visits'">{{ __('reports.traffic.heatmap_visits') }}</button>
                    <button type="button" x-on:click="show = 'submissions'" x-bind:aria-pressed="show === 'submissions'">{{ __('reports.traffic.heatmap_submissions') }}</button>
                </div>
            </div>
            <div x-show="show === 'visits'"><x-dashboard.heatmap :matrix="$data['heatmap']" :unit="mb_strtolower(__('reports.metrics.visitors'))" /></div>
            <div x-show="show === 'submissions'" x-cloak><x-dashboard.heatmap :matrix="$data['heatmapSubmissions']" :unit="mb_strtolower(__('reports.traffic.heatmap_submissions'))" /></div>
        </section>

        <section class="tdash-card">
            <x-dashboard.heading :title="__('reports.traffic.devices')" :info="__('dashboard-info.traffic.devices')" />
            <x-dashboard.hbars :rows="$devices" format="percent" :max="1" />
            <x-dashboard.heading :title="__('reports.traffic.cities')" :info="__('dashboard-info.traffic.cities')" />
            <x-dashboard.hbars :rows="$data['cities']" />
            <p class="tdash-help">{{ __('reports.traffic.cities_help') }}</p>
        </section>
    </div>

    <div class="tdash-grid tdash-11">
        <section class="tdash-card tdash-card--flush">
            <div class="tdash-head"><div><x-dashboard.heading :title="__('reports.traffic.pages')" :info="__('dashboard-info.traffic.pages')" /><p class="tdash-help">{{ __('reports.traffic.pages_help') }}</p></div></div>
            <div class="tdash-scroll"><table class="tdash-table">
                <thead><tr><th>{{ __('reports.dimensions.page') }}</th><th class="tdash-num">{{ __('reports.traffic.views') }}</th><th style="width: 24%"><span class="sr-only-dash">%</span></th><th class="tdash-num">{{ __('reports.traffic.landings') }}</th><th class="tdash-num">{{ __('reports.metrics.conversion') }}</th></tr></thead>
                <tbody>
                    @forelse ($data['pages'] as $row)
                        <tr>
                            <td>{{ $row['path'] }}</td>
                            <td class="tdash-num">{{ Format::value($row['views'], 'count') }}</td>
                            <td><div class="tdash-inline-bar"><span style="width: {{ $maxViews > 0 ? round(100 * $row['views'] / $maxViews, 1) : 0 }}%"></span></div></td>
                            <td class="tdash-num">{{ Format::value($row['landings'], 'count') }}</td>
                            <td class="tdash-num">{{ Format::percent($row['conversion']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="tdash-empty">{{ __('reports.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </section>

        <div class="tdash-grid">
            <section class="tdash-card tdash-card--flush">
                <div class="tdash-head"><div><x-dashboard.heading :title="__('reports.traffic.posts')" :info="__('dashboard-info.traffic.posts')" /><p class="tdash-help">{{ __('reports.traffic.posts_help') }}</p></div></div>
                <div class="tdash-scroll"><table class="tdash-table">
                    <thead><tr><th>{{ __('reports.dimensions.page') }}</th><th class="tdash-num">{{ __('reports.traffic.views') }}</th><th class="tdash-num">{{ __('reports.traffic.site') }}</th><th class="tdash-num">{{ __('reports.metrics.submissions') }}</th></tr></thead>
                    <tbody>
                        @forelse ($data['posts'] as $row)
                            <tr>
                                <td>{{ $row['title'] }}<div class="tdash-help">{{ __('reports.traffic.published', ['date' => $row['published_at']->format('d/m/Y')]) }}</div></td>
                                <td class="tdash-num">{{ $row['views'] }}</td>
                                <td class="tdash-num {{ ($row['lift'] ?? 0) > 0 ? 'tdash-good' : '' }}">{{ Format::change($row['lift']) ?? '—' }}</td>
                                <td class="tdash-num">{{ $row['submissions'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="tdash-empty">{{ __('reports.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table></div>
            </section>

            <section class="tdash-card tdash-card--flush">
                <div class="tdash-head"><x-dashboard.heading :title="__('reports.traffic.campaigns')" :info="__('dashboard-info.traffic.campaigns')" /></div>
                <div class="tdash-scroll"><table class="tdash-table">
                    <thead><tr><th>{{ __('reports.dimensions.campaign') }}</th><th>{{ __('reports.traffic.origin') }}</th><th class="tdash-num">{{ __('reports.metrics.visitors') }}</th><th class="tdash-num">{{ __('reports.metrics.submissions') }}</th><th class="tdash-num">{{ __('reports.metrics.conversion') }}</th></tr></thead>
                    <tbody>
                        @forelse ($data['campaigns'] as $row)
                            <tr><td>{{ $row['campaign'] }}</td><td>{{ $row['origin'] }}</td><td class="tdash-num">{{ $row['visitors'] }}</td><td class="tdash-num">{{ $row['submissions'] }}</td><td class="tdash-num">{{ Format::percent($row['conversion']) }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="tdash-empty">{{ __('reports.traffic.campaigns_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table></div>
            </section>
        </div>
    </div>
</div>
