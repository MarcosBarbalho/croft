@php
    use App\Support\Reports\Format;
@endphp
<div class="tdash">
    <div class="tdash-grid tdash-kpis">
        @foreach ($data['kpis'] as $kpi)
            <x-dashboard.kpi :kpi="$kpi" />
        @endforeach
        <div class="tdash-card tdash-kpi">
            <span class="tdash-kpi__label">{{ __('reports.pipeline.open') }}</span>
            <span class="tdash-kpi__value">{{ $data['open'] }}</span>
            <span class="tdash-kpi__note">{{ __('submissions.tabs.new') }} + {{ mb_strtolower(__('submissions.tabs.open')) }}</span>
        </div>
    </div>

    <div class="tdash-grid tdash-21">
        <section class="tdash-card">
            <div class="tdash-head"><h2>{{ __('reports.pipeline.by_category') }}</h2></div>
            @if ($data['byCategory'] !== [])
                <x-dashboard.stacked-chart :series="$data['byCategory']" :label="__('reports.pipeline.by_category')" />
            @else
                <p class="tdash-empty">{{ __('reports.empty') }}</p>
            @endif
        </section>
        <section class="tdash-card">
            <div class="tdash-head"><h2>{{ __('reports.pipeline.statuses') }}</h2></div>
            <x-dashboard.hbars :rows="$data['statuses']" />
        </section>
    </div>

    <div class="tdash-grid tdash-111">
        <section class="tdash-card">
            <h2 style="font-size: 1rem; font-weight: 600; margin: 0;">{{ __('reports.pipeline.response_times') }}</h2>
            <x-dashboard.hbars :rows="$data['responseTimes']" />
            <p class="tdash-help">{{ __('reports.pipeline.response_help') }}</p>
        </section>
        <section class="tdash-card">
            <h2 style="font-size: 1rem; font-weight: 600; margin: 0;">{{ __('reports.pipeline.close_by_category') }}</h2>
            <x-dashboard.hbars :rows="$data['closeByCategory']" format="percent" :max="1" />
            <p class="tdash-help">{{ __('reports.pipeline.close_help') }}</p>
        </section>
        <section class="tdash-card">
            <h2 style="font-size: 1rem; font-weight: 600; margin: 0;">{{ __('reports.pipeline.close_by_source') }}</h2>
            <x-dashboard.hbars :rows="$data['closeBySource']" format="percent" :max="1" />
        </section>
    </div>

    <div class="tdash-grid tdash-11">
        <section class="tdash-card tdash-card--flush">
            <div class="tdash-head"><div><h2>{{ __('reports.pipeline.forms') }}</h2><p class="tdash-help">{{ __('reports.pipeline.forms_help') }}</p></div></div>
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
            <div class="tdash-head"><h2>{{ __('reports.pipeline.blocked') }}</h2></div>
            <x-dashboard.time-chart :rows="$data['blockedSeries']" type="bars" :width="480" :height="130" :label="__('reports.metrics.blocked')" />
            <x-dashboard.hbars :rows="$data['blocked']" />
            <p class="tdash-help">{{ __('reports.pipeline.blocked_help') }}</p>
        </section>
    </div>
</div>
