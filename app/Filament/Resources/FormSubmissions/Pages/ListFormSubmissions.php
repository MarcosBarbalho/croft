<?php

namespace App\Filament\Resources\FormSubmissions\Pages;

use App\Enums\SubmissionStatus;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Models\FormSubmission;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListFormSubmissions extends ListRecords
{
    protected static string $resource = FormSubmissionResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $statuses = [
            'new' => [SubmissionStatus::New],
            'open' => [SubmissionStatus::Contacted, SubmissionStatus::Qualified],
            'closed' => [SubmissionStatus::Closed],
            'discarded' => [SubmissionStatus::Discarded],
        ];

        $tabs = ['all' => Tab::make(__('submissions.tabs.all'))];

        foreach ($statuses as $key => $values) {
            $tabs[$key] = Tab::make(__("submissions.tabs.{$key}"))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', $values))
                ->badge($key === 'new' ? FormSubmission::query()->whereIn('status', $values)->count() ?: null : null);
        }

        return $tabs;
    }
}
