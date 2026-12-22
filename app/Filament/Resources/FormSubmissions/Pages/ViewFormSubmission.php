<?php

namespace App\Filament\Resources\FormSubmissions\Pages;

use App\Filament\Resources\FormSubmissions\Actions\ChangeStatusAction;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Models\FormSubmission;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * @property FormSubmission $record
 */
class ViewFormSubmission extends ViewRecord
{
    protected static string $resource = FormSubmissionResource::class;

    public function getTitle(): string
    {
        return $this->record->contactName() ?? __('submissions.model').' #'.$this->record->id;
    }

    protected function getHeaderActions(): array
    {
        $email = $this->record->contactEmail();

        return [
            Action::make('reply')
                ->label(__('submissions.actions.reply'))
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->url($email === null ? null : 'mailto:'.$email)
                ->visible($email !== null),
            ChangeStatusAction::make(),
            DeleteAction::make(),
        ];
    }
}
