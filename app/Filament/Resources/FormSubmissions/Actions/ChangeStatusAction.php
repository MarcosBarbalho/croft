<?php

namespace App\Filament\Resources\FormSubmissions\Actions;

use App\Enums\SubmissionStatus;
use App\Models\FormSubmission;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * Muda o status de uma resposta; ao escolher "Fechado", pede o valor do projeto
 * (opcional, em reais; gravado em centavos).
 */
class ChangeStatusAction
{
    public static function make(): Action
    {
        return Action::make('changeStatus')
            ->label(__('submissions.actions.change_status'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->authorize('update')
            ->modalWidth('lg')
            ->fillForm(fn (FormSubmission $record): array => [
                'status' => $record->status,
                'project_value' => $record->project_value === null ? null : $record->project_value / 100,
            ])
            ->schema([
                ToggleButtons::make('status')
                    ->label(__('submissions.fields.status'))
                    ->options(SubmissionStatus::class)
                    ->inline()
                    ->required()
                    ->live(),
                TextInput::make('project_value')
                    ->label(__('submissions.fields.project_value'))
                    ->helperText(__('submissions.fields.project_value_help'))
                    ->prefix('R$')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(1_000_000_000)
                    ->visible(fn (Get $get): bool => self::isClosed($get('status'))),
            ])
            ->action(function (array $data, FormSubmission $record): void {
                $record->moveTo(SubmissionStatus::from(self::statusValue($data['status'])), self::cents($data['project_value'] ?? null));
            })
            ->successNotificationTitle(__('submissions.actions.status_changed'));
    }

    /**
     * Valor digitado em reais para centavos (vazio = sem valor).
     */
    public static function cents(mixed $value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        return (int) round((float) $value * 100);
    }

    public static function statusValue(mixed $status): string
    {
        return $status instanceof SubmissionStatus ? $status->value : (is_string($status) ? $status : '');
    }

    private static function isClosed(mixed $status): bool
    {
        return self::statusValue($status) === SubmissionStatus::Closed->value;
    }
}
