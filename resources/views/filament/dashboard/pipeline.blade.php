@php
    use App\Support\Reports\Format;
@endphp
<div class="tdash">
    <div class="tdash-grid tdash-kpis">
        @foreach ($data['kpis'] as $kpi)
            <x-dashboard.kpi :kpi="$kpi" />
        @endforeach
        <div class="tdash-card tdash-kpi">
            <span class="tdash-title">
                <span class="tdash-kpi__label">{{ __('reports.pipeline.open') }}</span>
                <x-dashboard.info :title="__('reports.pipeline.open')" :info="__('dashboard-info.pipeline.open')" />
            </span>
            <span class="tdash-kpi__value">{{ $data['open'] }}</span>
            <span class="tdash-kpi__note">{{ __('submissions.tabs.new') }} + {{ mb_strtolower(__('submissions.tabs.open')) }}</span>
        </div>
    </div>

    <div class="tdash-grid tdash-21">
        <section class="tdash-card">
            <div class="tdash-head"><x-dashboard.heading :title="__('reports.pipeline.by_category')" :info="__('dashboard-info.pipeline.by_category')" /></div>
            @if ($data['byCategory'] !== [])
                <x-dashboard.stacked-chart :series="$data['byCategory']" :label="__('reports.pipeline.by_category')" />
            @else
                <p class="tdash-empty">{{ __('reports.empty') }}</p>
            @endif
        </section>
        <section class="tdash-card">
            <div class="tdash-head"><x-dashboard.heading :title="__('reports.pipeline.statuses')" :info="__('dashboard-info.blocks.statuses')" /></div>
            <x-dashboard.hbars :rows="$data['statuses']" />
        </section>
    </div>

    <div class="tdash-grid tdash-111">
        <section class="tdash-card">
            <x-dashboard.heading :title="__('reports.pipeline.response_times')" :info="__('dashboard-info.pipeline.response_times')" />
            <x-dashboard.hbars :rows="$data['responseTimes']" />
            <p class="tdash-help">{{ __('reports.pipeline.response_help') }}</p>
        </section>
        <section class="tdash-card">
            <x-dashboard.heading :title="__('reports.pipeline.close_by_category')" :info="__('dashboard-info.pipeline.close_by_category')" />
            <x-dashboard.hbars :rows="$data['closeByCategory']" format="percent" :max="1" />
            <p class="tdash-help">{{ __('reports.pipeline.close_help') }}</p>
        </section>
        <section class="tdash-card">
            <x-dashboard.heading :title="__('reports.pipeline.close_by_source')" :info="__('dashboard-info.pipeline.close_by_source')" />
            <x-dashboard.hbars :rows="$data['closeBySource']" format="percent" :max="1" />
        </section>
    </div>

    <div class="tdash-grid tdash-11">
        <section class="tdash-card tdash-card--flush">
            <div class="tdash-head"><div><x-dashboard.heading :title="__('reports.pipeline.forms')" :info="__('dashboard-info.pipeline.forms')" /><p class="tdash-help">{{ __('reports.pipeline.forms_help') }}</p></div></div>
            <div class="tdash-scroll"><table class="tdash-table">
                <thead><tr><th>{{ __('reports.dimensions.form') }}</th><th>{{ __('reports.pipeline.versions') }}</th><th class="tdash-num">{{ __('reports.metrics.submissions') }}</th><th>{{ __('submissions.fields.status') }}</th></tr></thead>
                <tbody>
                    @forelse ($data['forms'] as $row)
                        <tr><td>{{ $row['name'] }}</td><td class="tdash-help">{{ $row['versions'] }}</td><td class="tdash-num">{{ $row['total'] }}</td><td><span class="tdash-badge">{{ __("reports.pipeline.form_states.{$row['state']}") }}</span></td></tr>
                    @empty
                        <tr><td colspan="4" class="tdash-empty">{{ __('reports.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </section>
        <section class="tdash-card">
            <div class="tdash-head"><x-dashboard.heading :title="__('reports.pipeline.blocked')" :info="__('dashboard-info.metrics.blocked')" /></div>
            <x-dashboard.time-chart :rows="$data['blockedSeries']" type="bars" :width="480" :height="130" :label="__('reports.metrics.blocked')" />
            <x-dashboard.hbars :rows="$data['blocked']" />
            <p class="tdash-help">{{ __('reports.pipeline.blocked_help') }}</p>
        </section>
    </div>
</div>
