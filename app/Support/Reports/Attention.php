<?php

namespace App\Support\Reports;

use App\Enums\ReportMetric;
use App\Enums\SubmissionStatus;
use App\Filament\Resources\Forms\FormResource;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Models\FormSubmission;
use App\Support\Value;
use Illuminate\Support\Carbon;

/**
 * O que pede ação do dono agora. Pedidos parados valem em qualquer data; só o
 * abandono do Contato depende do período. Itens zerados não aparecem.
 */
final class Attention
{
    /**
     * @return list<array{key: string, value: string, label: string, help: string, action: string, url: string}>
     */
    public static function items(Period $period): array
    {
        $items = [];
        $unanswered = FormSubmission::query()->where('status', SubmissionStatus::New);
        $count = (clone $unanswered)->count();

        if ($count > 0) {
            $oldest = Carbon::parse(Value::string((clone $unanswered)->min('created_at')))->format('d/m/Y');
            $items[] = self::item('unanswered', $count, ['date' => $oldest], FormSubmissionResource::getUrl('index', ['tab' => 'new']));
        }

        foreach (['stalled_contacted' => SubmissionStatus::Contacted, 'stalled_qualified' => SubmissionStatus::Qualified] as $key => $status) {
            $count = FormSubmission::query()->where('status', $status)->stalled()->count();

            if ($count > 0) {
                $items[] = self::item($key, $count, ['days' => FormSubmission::STALLED_DAYS], FormSubmissionResource::getUrl('index', [
                    'filters' => ['status' => ['values' => [$status->value]], 'stalled' => ['isActive' => 'true']],
                ]));
            }
        }

        $visitors = Reports::base(ReportMetric::VIEWS, $period)->where('route', 'contact')->distinct()->count('visitor');
        $lost = max(0, $visitors - (int) Reports::total(ReportMetric::Submissions, $period));

        if ($lost > 0) {
            $items[] = self::item('abandoned', Format::percent($lost / $visitors), [
                'lost' => Format::value($lost, 'count'),
                'visitors' => Format::value($visitors, 'count'),
            ], FormResource::getUrl());
        }

        return $items;
    }

    /**
     * @param  array<string, string|int>  $replace
     * @return array{key: string, value: string, label: string, help: string, action: string, url: string}
     */
    private static function item(string $key, int|string $value, array $replace, string $url): array
    {
        $text = fn (string $part): string => Value::string(__("reports.attention.{$key}.{$part}", $replace));

        return [
            'key' => $key,
            'value' => is_int($value) ? Format::value($value, 'count') : $value,
            'label' => is_int($value) ? trans_choice("reports.attention.{$key}.label", $value, $replace) : $text('label'),
            'help' => $text('help'),
            'action' => $text('action'),
            'url' => $url,
        ];
    }
}
