<div class="tdash-sub">{{ __('reports.metrics.visitors') }}</div>
<x-dashboard.time-chart :rows="$visitors" :markers="$posts" :label="__('reports.metrics.visitors')" />
<div class="tdash-sub">{{ __('reports.metrics.submissions') }}</div>
<x-dashboard.time-chart :rows="$submissions" type="bars" :height="110" :label="__('reports.metrics.submissions')" />
<x-dashboard.data-table :rows="$visitors" :heading="__('reports.dimensions.day')" :value-heading="__('reports.metrics.visitors')" />
