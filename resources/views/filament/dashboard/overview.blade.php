@php
    use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
    use App\Support\Reports\Format;
    use App\Support\Reports\Reports;
    $funnel = $data['funnel'];
    $categoryTotal = array_sum(array_column($data['categories'], 'value'));
@endphp
<div class="tdash">
    <div class="tdash-grid tdash-kpis tdash-kpis--lead">
        <div class="tdash-card tdash-kpi">
            <span class="tdash-kpi__label">{{ __('reports.overview.waiting') }}</span>
            <span class="tdash-kpi__value">{{ $data['waiting']['count'] }}</span>
            <span class="tdash-kpi__note">{{ $data['waiting']['oldest'] ? __('reports.overview.waiting_oldest', ['date' => \Illuminate\Support\Carbon::parse($data['waiting']['oldest'])->format('d/m')]) : __('reports.overview.waiting_none') }}</span>
        </div>
        @foreach ($data['kpis'] as $kpi)
            <x-dashboard.kpi :kpi="$kpi" />
        @endforeach
    </div>

    <div class="tdash-grid tdash-21">
        <section class="tdash-card">
            <div class="tdash-head"><h2>{{ __('reports.overview.daily') }}</h2><p class="tdash-help">{{ __('reports.overview.daily_help') }}</p></div>
            <div class="tdash-sub">{{ __('reports.metrics.visitors') }}</div>
            <x-dashboard.time-chart :rows="$data['visitors']" :markers="$data['posts']" :label="__('reports.metrics.visitors')" />
            <div class="tdash-sub">{{ __('reports.metrics.submissions') }}</div>
            <x-dashboard.time-chart :rows="$data['submissions']" type="bars" :height="110" :label="__('reports.metrics.submissions')" />
            <x-dashboard.data-table :rows="$data['visitors']" :heading="__('reports.dimensions.day')" :value-heading="__('reports.metrics.visitors')" />
        </section>

        <section class="tdash-card">
            <div class="tdash-head"><h2>{{ __('reports.funnel.title') }}</h2></div>
            <p class="tdash-help">{{ __('reports.funnel.help') }}</p>
            @foreach ($funnel as $i => $step)
                <div class="tdash-hbar">
                    <span title="{{ $step['label'] }}">{{ $step['label'] }}</span>
                    <span class="tdash-track"><span style="width: {{ $funnel[0]['value'] > 0 ? max(1, round(100 * $step['value'] / $funnel[0]['value'], 1)) : 0 }}%"></span></span>
                    <span class="tdash-num">{{ Format::value($step['value'], 'count') }}</span>
                    @if ($i > 0)
                        <span class="tdash-funnel-step">{{ __('reports.funnel.step', ['percent' => Format::percent(Reports::ratio($step['value'], $funnel[$i - 1]['value']))]) }}</span>
                    @endif
                </div>
            @endforeach
            <div class="tdash-note">{{ __('reports.funnel.summary', ['conversion' => Format::percent(Reports::ratio($funnel[3]['value'], $funnel[0]['value'])), 'closing' => Format::percent(Reports::ratio($funnel[5]['value'], $funnel[3]['value']))]) }}</div>
        </section>
    </div>

    <div class="tdash-grid tdash-12">
        <section class="tdash-card">
            <div class="tdash-head"><h2>{{ __('reports.overview.by_category') }}</h2></div>
            @if ($categoryTotal > 0)
                <div class="tdash-stack">
                    @foreach ($data['categories'] as $row)
                        <span style="width: {{ round(100 * $row['value'] / $categoryTotal, 1) }}%; background: {{ $row['color'] }}" title="{{ $row['label'] }}: {{ $row['value'] }}"></span>
                    @endforeach
                </div>
                @foreach ($data['categories'] as $row)
                    <div class="tdash-head">
                        <span class="tdash-swatch-row"><i class="tdash-swatch" style="background: {{ $row['color'] }}"></i>{{ $row['label'] }}</span>
                        <span class="tdash-help">{{ $row['value'] }} · {{ Format::percent($row['value'] / $categoryTotal) }}</span>
                    </div>
                @endforeach
            @else
                <p class="tdash-empty">{{ __('reports.empty') }}</p>
            @endif
        </section>

        <section class="tdash-card tdash-card--flush">
            <div class="tdash-head"><h2>{{ __('reports.overview.latest') }}</h2><a class="tdash-link" href="{{ FormSubmissionResource::getUrl() }}">{{ __('reports.overview.see_all') }} →</a></div>
            <div class="tdash-scroll"><table class="tdash-table">
                <thead><tr><th>{{ __('submissions.fields.contact') }}</th><th>{{ __('submissions.fields.category') }}</th><th>{{ __('submissions.fields.source') }}</th><th>{{ __('submissions.fields.created_at') }}</th><th>{{ __('submissions.fields.status') }}</th></tr></thead>
                <tbody>
                    @forelse ($data['latest'] as $submission)
                        <tr>
                            <td><a href="{{ FormSubmissionResource::getUrl('view', ['record' => $submission]) }}" class="tdash-link">{{ $submission->contactName() ?? '#'.$submission->id }}</a></td>
                            <td>{{ $submission->category_name ?? __('submissions.fields.other_category') }}</td>
                            <td>{{ $submission->source?->getLabel() ?? '—' }}</td>
                            <td>{{ $submission->created_at?->format('d/m H:i') }}</td>
                            <td><span class="tdash-badge">{{ $submission->status->getLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="tdash-empty">{{ __('reports.overview.waiting_none') }}</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </section>
    </div>
</div>
