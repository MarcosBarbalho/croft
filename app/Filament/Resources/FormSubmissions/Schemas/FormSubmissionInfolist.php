<?php

namespace App\Filament\Resources\FormSubmissions\Schemas;

use App\Enums\SubmissionStatus;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Models\FormSubmission;
use App\Models\SubmissionNote;
use App\Models\SubmissionNotice;
use App\Support\Value;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Spatie\Activitylog\Models\Activity;

class FormSubmissionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Grid::make(1)
                    ->columnSpan(2)
                    ->schema([
                        Section::make(__('submissions.sections.answers'))
                            ->schema([
                                RepeatableEntry::make('data')
                                    ->hiddenLabel()
                                    ->contained(false)
                                    ->grid(2)
                                    ->schema([
                                        TextEntry::make('label')
                                            ->hiddenLabel()
                                            ->color('gray')
                                            ->size('sm'),
                                        TextEntry::make('value')
                                            ->hiddenLabel()
                                            ->weight(FontWeight::Medium)
                                            ->formatStateUsing(fn (mixed $state): string => self::answer($state))
                                            ->placeholder('—'),
                                    ]),
                            ]),
                    ]),
                Grid::make(1)
                    ->columnSpan(1)
                    ->schema([
                        Section::make(__('submissions.sections.triage'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('status')
                                    ->label(__('submissions.fields.status'))
                                    ->badge(),
                                TextEntry::make('project_value')
                                    ->label(__('submissions.fields.project_value'))
                                    ->formatStateUsing(fn (?int $state): ?string => FormSubmissionResource::money($state))
                                    ->placeholder('—')
                                    ->visible(fn (FormSubmission $record): bool => $record->status === SubmissionStatus::Closed || $record->project_value !== null),
                                TextEntry::make('contacted_at')
                                    ->label(__('submissions.fields.contacted_at'))
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder('—'),
                                TextEntry::make('status_changed_at')
                                    ->label(__('submissions.fields.status_changed_at'))
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder('—'),
                            ]),
                        Section::make(__('submissions.sections.origin'))
                            ->description(__('submissions.sections.origin_help'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('source')
                                    ->label(__('submissions.fields.source'))
                                    ->placeholder('—'),
                                TextEntry::make('referrer_host')
                                    ->label(__('submissions.fields.referrer'))
                                    ->placeholder('—'),
                                TextEntry::make('utm_campaign')
                                    ->label(__('submissions.fields.campaign'))
                                    ->state(fn (FormSubmission $record): ?string => self::campaign($record))
                                    ->placeholder('—')
                                    ->columnSpanFull(),
                                TextEntry::make('landing_path')
                                    ->label(__('submissions.fields.landing_path'))
                                    ->placeholder('—')
                                    ->columnSpanFull(),
                                TextEntry::make('pages_viewed')
                                    ->label(__('submissions.fields.pages_viewed'))
                                    ->placeholder('—'),
                                TextEntry::make('minutes_to_submit')
                                    ->label(__('submissions.fields.minutes_to_submit'))
                                    ->formatStateUsing(fn (?int $state): ?string => $state === null ? null : Value::string(__('submissions.fields.minutes', ['count' => $state])))
                                    ->placeholder('—'),
                                TextEntry::make('device')
                                    ->label(__('submissions.fields.device'))
                                    ->placeholder('—'),
                                TextEntry::make('city')
                                    ->label(__('submissions.fields.place'))
                                    ->state(fn (FormSubmission $record): ?string => self::place($record))
                                    ->placeholder('—'),
                            ]),
                        Section::make(__('submissions.sections.details'))
                            ->schema([
                                TextEntry::make('created_at')
                                    ->label(__('submissions.fields.created_at'))
                                    ->dateTime('d/m/Y H:i'),
                                TextEntry::make('category_name')
                                    ->label(__('submissions.fields.category'))
                                    ->placeholder(__('submissions.fields.other_category')),
                                TextEntry::make('form.name')
                                    ->label(__('submissions.fields.form'))
                                    ->suffix(fn (FormSubmission $record): string => ' · '.__('submissions.fields.form_version', ['version' => $record->form_version])),
                                TextEntry::make('consented_at')
                                    ->label(__('submissions.fields.consented_at'))
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder('—'),
                            ]),
                        Section::make(__('notices.history.title'))
                            ->visible(fn (FormSubmission $record): bool => $record->notices->isNotEmpty())
                            ->schema([
                                RepeatableEntry::make('notices')
                                    ->hiddenLabel()
                                    ->contained(false)
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('recipient')
                                            ->label(fn (SubmissionNotice $record): string => $record->channel->getLabel())
                                            ->placeholder(__('notices.history.telegram_chat')),
                                        TextEntry::make('status')
                                            ->hiddenLabel()
                                            ->badge()
                                            ->tooltip(fn (SubmissionNotice $record): ?string => $record->sent_at?->format('d/m/Y H:i')),
                                        TextEntry::make('error')
                                            ->hiddenLabel()
                                            ->color('danger')
                                            ->size('sm')
                                            ->columnSpanFull()
                                            ->visible(fn (SubmissionNotice $record): bool => $record->error !== null),
                                    ]),
                            ]),
                        Section::make(__('submissions.sections.history'))
                            ->schema([
                                RepeatableEntry::make('history')
                                    ->hiddenLabel()
                                    ->contained(false)
                                    ->state(fn (FormSubmission $record): array => self::history($record))
                                    ->schema([
                                        TextEntry::make('text')
                                            ->hiddenLabel(),
                                        TextEntry::make('meta')
                                            ->hiddenLabel()
                                            ->color('gray')
                                            ->size('sm'),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Valor de uma resposta para exibir: listas viram texto separado por vírgula.
     */
    public static function answer(mixed $state): string
    {
        if (is_array($state)) {
            return implode(', ', array_map(fn (mixed $item): string => Value::string($item), $state));
        }

        if (is_bool($state)) {
            return $state ? __('Yes') : __('No');
        }

        return Value::string($state);
    }

    private static function campaign(FormSubmission $record): ?string
    {
        $parts = array_filter([$record->utm_campaign, implode(' / ', array_filter([$record->utm_source, $record->utm_medium]))]);

        return $parts === [] ? null : implode(' · ', $parts);
    }

    private static function place(FormSubmission $record): ?string
    {
        $parts = array_filter([$record->city, $record->country]);

        return $parts === [] ? null : implode(', ', $parts);
    }

    /**
     * Linha do tempo: envio, mudanças de status e valor, anotações (mais recentes primeiro).
     *
     * @return list<array{text: string, meta: string}>
     */
    public static function history(FormSubmission $record): array
    {
        /** @var list<array{text: string, meta: string}> $items */
        $items = Activity::query()
            ->with('causer')
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query->where('subject_type', $record->getMorphClass())->where('subject_id', $record->getKey())->where('event', 'updated'))
                ->orWhere(fn ($query) => $query->where('subject_type', (new SubmissionNote)->getMorphClass())->where('event', 'created')->where('properties->attributes->form_submission_id', $record->getKey())))
            ->latest('id')
            ->get()
            ->flatMap(fn (Activity $activity): array => self::describe($activity))
            ->values()
            ->all();

        return [...$items, ['text' => Value::string(__('submissions.history.received')), 'meta' => $record->created_at?->format('d/m/Y H:i') ?? '']];
    }

    /**
     * @return list<array{text: string, meta: string}>
     */
    private static function describe(Activity $activity): array
    {
        $causer = $activity->causer;
        $meta = $activity->created_at?->format('d/m/Y H:i').' · '.(is_object($causer) && isset($causer->name) ? Value::string($causer->name) : Value::string(__('submissions.history.nobody')));

        if ($activity->event === 'created') {
            return [['text' => Value::string(__('submissions.history.note')), 'meta' => $meta]];
        }

        $new = (array) $activity->properties?->get('attributes', []);
        $old = (array) $activity->properties?->get('old', []);
        $lines = [];

        if (array_key_exists('status', $new)) {
            $lines[] = ['text' => Value::string(__('submissions.history.status', [
                'from' => SubmissionStatus::tryFrom(Value::string($old['status'] ?? ''))?->getLabel() ?? '—',
                'to' => SubmissionStatus::tryFrom(Value::string($new['status']))?->getLabel() ?? '—',
            ])), 'meta' => $meta];
        }

        if (array_key_exists('project_value', $new) && is_numeric($new['project_value'])) {
            $lines[] = ['text' => Value::string(__('submissions.history.value', ['value' => FormSubmissionResource::money((int) $new['project_value'])])), 'meta' => $meta];
        }

        return $lines;
    }
}
