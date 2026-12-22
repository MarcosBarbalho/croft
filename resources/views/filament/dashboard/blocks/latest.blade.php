@php
    use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
    use App\Models\FormSubmission;
    use App\Support\Reports\Block;
@endphp
<div class="tdash-scroll"><table class="tdash-table tdash-table--inset">
    <thead><tr><th>{{ __('submissions.fields.contact') }}</th><th>{{ __('submissions.fields.category') }}</th><th>{{ __('reports.blocks.budget') }}</th><th>{{ __('reports.blocks.titles.project_city') }}</th><th>{{ __('submissions.fields.source') }}</th><th>{{ __('submissions.fields.created_at') }}</th><th>{{ __('submissions.fields.status') }}</th></tr></thead>
    <tbody>
        @forelse ($rows as $submission)
            <tr>
                <td><a href="{{ FormSubmissionResource::getUrl('view', ['record' => $submission]) }}" class="tdash-link">{{ $submission->contactName() ?? '#'.$submission->id }}</a></td>
                <td>{{ $submission->category_name ?? __('submissions.fields.other_category') }}</td>
                <td>{{ $submission->answerTo([Block::BUDGET_KEY]) ?? '—' }}</td>
                <td>{{ $submission->answerTo(FormSubmission::CITY_KEYS) ?? '—' }}</td>
                <td>{{ $submission->source?->getLabel() ?? '—' }}</td>
                <td>{{ $submission->created_at?->format('d/m H:i') }}</td>
                <td><span class="tdash-badge">{{ $submission->status->getLabel() }}</span></td>
            </tr>
        @empty
            <tr><td colspan="7" class="tdash-empty">{{ __('reports.blocks.no_open') }}</td></tr>
        @endforelse
    </tbody>
</table></div>
