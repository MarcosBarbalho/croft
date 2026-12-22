<?php

use App\Enums\ReportDimension;
use App\Enums\ReportMetric;
use App\Enums\SubmissionStatus;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\PageView;
use App\Models\Post;
use App\Support\Reports\Attention;
use App\Support\Reports\Block;
use App\Support\Reports\CategoryColors;
use App\Support\Reports\DashboardData;
use App\Support\Reports\Format;
use App\Support\Reports\Period;
use App\Support\Reports\ReportFilters;
use App\Support\Reports\Reports;

/**
 * Motor dos relatórios: medida × divisão × filtros × período.
 */
beforeEach(function (): void {
    $this->travelTo(now()->setDate(2026, 12, 21)->setTime(15, 0));
});

function reportVisit(string $visitor, string $at, array $attributes = []): void
{
    PageView::query()->create(['visitor' => $visitor, 'path' => '/', 'route' => 'home', 'source' => 'search', 'device' => 'mobile', 'created_at' => $at, ...$attributes]);
}

function reportRequest(string $at, array $attributes = []): FormSubmission
{
    $submission = FormSubmission::factory()->create(['source' => 'search', ...$attributes]);
    $submission->created_at = $at;
    $submission->save();

    return $submission;
}

it('counts visitors, submissions and conversion, with the previous period', function (): void {
    reportVisit('a', '2026-12-20 10:00');
    reportVisit('a', '2026-12-20 10:05');
    reportVisit('b', '2026-12-19 21:00', ['source' => 'social']);
    reportVisit('c', '2026-11-10 09:00');
    reportRequest('2026-12-20 10:10');

    $period = Period::resolve('30d');

    expect(Reports::total(ReportMetric::Visitors, $period))->toBe(2)
        ->and(Reports::total(ReportMetric::PageViews, $period))->toBe(3)
        ->and(Reports::total(ReportMetric::Conversion, $period))->toBe(0.5)
        ->and(Reports::total(ReportMetric::Visitors, $period->previous()))->toBe(1)
        ->and(Reports::total(ReportMetric::Visitors, $period, ['source' => ['social']]))->toBe(1)
        // status não existe nas visitas: o filtro é ignorado ali.
        ->and(Reports::total(ReportMetric::Visitors, $period, ['status' => ['closed']]))->toBe(2);
});

it('fills days without data and orders the other dimensions by value', function (): void {
    reportVisit('a', '2026-12-20 10:00');
    reportVisit('b', '2026-12-20 11:00', ['source' => 'social']);
    reportVisit('c', '2026-12-18 11:00', ['source' => 'social']);

    $period = Period::resolve('7d');
    $days = Reports::breakdown(ReportMetric::Visitors, ReportDimension::Day, $period);

    expect($days)->toHaveCount(7)
        ->and(array_column($days, 'value'))->toBe([0, 0, 0, 1, 0, 2, 0])
        ->and($days[5]['label'])->toBe('20/12')
        ->and(array_column(Reports::breakdown(ReportMetric::Visitors, ReportDimension::Source, $period), 'label'))->toBe(['Redes sociais', 'Busca']);
});

it('computes closed value, ticket, close rate and the median first response', function (): void {
    reportRequest('2026-12-10 09:00', ['status' => SubmissionStatus::Closed, 'project_value' => 30_000_000, 'contacted_at' => '2026-12-10 11:00']);
    reportRequest('2026-12-11 09:00', ['status' => SubmissionStatus::Closed, 'project_value' => 10_000_000, 'contacted_at' => '2026-12-11 13:00']);
    reportRequest('2026-12-12 09:00', ['status' => SubmissionStatus::Discarded, 'contacted_at' => '2026-12-12 15:00']);
    reportRequest('2026-12-13 09:00');

    $period = Period::resolve('30d');

    expect(Reports::total(ReportMetric::ClosedValue, $period))->toEqual(400_000)
        ->and(Reports::total(ReportMetric::AverageTicket, $period))->toEqual(200_000)
        ->and(round((float) Reports::total(ReportMetric::CloseRate, $period), 3))->toBe(0.667)
        ->and(Reports::total(ReportMetric::FirstResponse, $period))->toBe(4.0)
        ->and(Format::money(400_000))->toBe('R$ 400 mil')
        ->and(Format::hours(50))->toBe('2,1 dias')
        ->and(Format::change(-0.25))->toBe('↓ 25%')
        ->and(Format::change(247.17))->toBe('↑ mais de 999%');
});

function reportQuestion(string $key, array $options): void
{
    Form::factory()->create(['groups' => [['title' => null, 'fields' => [['key' => $key, 'type' => 'multi_choice', 'label' => 'Pergunta', 'options' => $options]]]]]);
}

it('groups submissions by the answer to a question, counting each choice', function (): void {
    reportQuestion('ambientes', ['Sala', 'Cozinha']);
    reportRequest('2026-12-10 09:00', ['data' => [['key' => 'ambientes', 'label' => 'Ambientes', 'value' => ['Sala', 'Cozinha']]]]);
    reportRequest('2026-12-11 09:00', ['data' => [['key' => 'ambientes', 'label' => 'Ambientes', 'value' => ['Sala']]]]);

    $rows = Reports::breakdown(ReportMetric::Submissions, ReportDimension::Answer, Period::resolve('30d'), answerKey: 'ambientes');

    expect(array_column($rows, 'value', 'label'))->toBe(['Sala' => 2, 'Cozinha' => 1]);
});

it('builds the funnel from visits and submissions', function (): void {
    reportVisit('a', '2026-12-20 10:00');
    reportVisit('a', '2026-12-20 10:02', ['path' => '/projetos', 'route' => 'projects.index']);
    reportVisit('a', '2026-12-20 10:05', ['path' => '/contato', 'route' => 'contact']);
    reportVisit('b', '2026-12-20 12:00');
    reportRequest('2026-12-20 10:10', ['status' => SubmissionStatus::Qualified]);

    $funnel = array_column((new DashboardData(Period::resolve('30d')))->funnel(), 'value');

    expect($funnel)->toBe([2, 1, 1, 1, 1, 0]);
});

it('falls back to the default period when a custom date is invalid', function (?string $from, ?string $until): void {
    expect(Period::resolve('custom', $from, $until)->key())->toBe(Period::resolve(Period::DEFAULT)->key());
})->with([
    'text' => ['abc', '2026-12-01'],
    'impossible day' => ['2026-02-31', '2026-12-01'],
    'empty' => ['2026-12-01', ''],
    'missing' => [null, '2026-12-01'],
]);

it('sums the smaller categories into "Demais" so the charts match the total', function (): void {
    foreach (['A' => 3, 'B' => 3, 'C' => 3, 'D' => 3, 'E' => 3, 'F' => 2] as $category => $count) {
        foreach (range(1, $count) as $ignored) {
            reportRequest('2026-12-10 09:00', ['category_name' => $category]);
        }
    }
    reportRequest('2026-12-10 09:00', ['category_name' => null]);

    $data = new DashboardData(Period::resolve('30d'));
    $series = $data->pipeline()['byCategory'];
    $totals = array_map(fn (array $item): int => array_sum(array_column($item['rows'], 'value')), $series);

    expect($series)->toHaveCount(6)
        ->and($series[5]['label'])->toBe('Demais')
        ->and($totals)->toBe([3, 3, 3, 3, 3, 3])
        ->and(array_sum(array_column($data->categories(), 'value')))->toBe(18);
});

it('shows the effect of a post only after its 7 days are complete', function (): void {
    Post::factory()->published()->create(['published_at' => '2026-12-18 09:00']);
    Post::factory()->published()->create(['published_at' => '2026-12-10 09:00']);
    reportVisit('a', '2026-12-05 10:00');
    reportVisit('b', '2026-12-11 10:00');
    reportVisit('c', '2026-12-12 10:00');

    expect(array_column((new DashboardData(Period::resolve('30d')))->postEffect(), 'lift'))->toBe([null, 1.0]);
});

it('keeps the color of a category when its ranking or the period changes', function (): void {
    reportRequest('2026-10-01 09:00', ['category_name' => 'Residencial']);
    reportRequest('2026-10-02 09:00', ['category_name' => 'Residencial']);
    reportRequest('2026-12-19 09:00', ['category_name' => 'Reforma']);
    reportRequest('2026-12-20 09:00', ['category_name' => 'Reforma']);
    reportRequest('2026-12-20 10:00', ['category_name' => 'Residencial']);
    reportRequest('2026-12-20 11:00', ['category_name' => null]);

    $colors = function (string $period): array {
        $data = new DashboardData(Period::resolve($period));

        return [array_column($data->categories(), 'color', 'label'), array_column($data->pipeline()['byCategory'], 'color', 'label')];
    };
    $expected = ['Residencial' => 'var(--tdash-cat-1)', 'Reforma' => 'var(--tdash-cat-2)', 'Outro' => 'var(--tdash-cat-3)'];

    foreach ([...$colors('7d'), ...$colors('12m')] as $result) {
        expect($result)->toEqual($expected);
    }
});

it('never repeats a color among the categories shown together', function (): void {
    foreach (range(1, 10) as $number) {
        reportRequest('2026-12-10 09:00', ['category_name' => "Tipo {$number}"]);
    }

    expect(CategoryColors::slots(['Tipo 1', 'Tipo 2', 'Tipo 9']))->toBe(['Tipo 1' => 1, 'Tipo 2' => 2, 'Tipo 9' => 3]);
});

it('merges answers that differ only in case or spaces', function (): void {
    foreach (['Campinas', 'campinas ', 'Campinas', 'Santos'] as $city) {
        reportRequest('2026-12-10 09:00', ['data' => [['key' => 'cidade', 'label' => 'Cidade', 'value' => $city]]]);
    }

    $rows = Reports::breakdown(ReportMetric::Submissions, ReportDimension::Answer, Period::resolve('30d'), answerKey: 'cidade');

    expect(array_column($rows, 'value', 'label'))->toBe(['Campinas' => 3, 'Santos' => 1]);
});

it('keeps the order of the options of a choice question', function (): void {
    Form::factory()->create(['groups' => [['title' => null, 'fields' => [
        ['key' => 'faixa', 'type' => 'select', 'label' => 'Faixa', 'options' => ['Baixa', 'Média', 'Alta']],
    ]]]]);

    foreach (['Alta', 'Alta', 'Média', 'Média', 'Média', 'Baixa'] as $answer) {
        reportRequest('2026-12-10 09:00', ['data' => [['key' => 'faixa', 'label' => 'Faixa', 'value' => $answer]]]);
    }

    $rows = Reports::breakdown(ReportMetric::Submissions, ReportDimension::Answer, Period::resolve('30d'), answerKey: 'faixa');

    expect(array_column($rows, 'label'))->toBe(['Baixa', 'Média', 'Alta']);
});

it('lists what needs attention and hides what is at zero', function (): void {
    reportRequest('2026-06-01 09:00');
    reportRequest('2026-06-01 09:00', ['status' => SubmissionStatus::Contacted, 'status_changed_at' => now()->subDays(31)]);
    reportRequest('2026-06-01 09:00', ['status' => SubmissionStatus::Contacted, 'status_changed_at' => now()->subDays(29)]);

    $items = Attention::items(Period::resolve('30d'));

    expect(array_column($items, 'value', 'key'))->toBe(['unanswered' => '1', 'stalled_contacted' => '1'])
        ->and($items[0]['help'])->toContain('01/06/2026');
});

it('filters by an answer, including multiple choice, accents and quotes', function (): void {
    foreach (['Até R$ 300 mil', ['Sala', 'Até R$ 300 mil'], 'Tijolo "à vista"', 'Outro'] as $value) {
        reportRequest('2026-12-10 09:00', ['data' => [['key' => 'escolha', 'label' => 'Escolha', 'value' => $value]]]);
    }

    $total = fn (string ...$values): float|int|null => Reports::total(ReportMetric::Submissions, Period::resolve('30d'), ['answer:escolha' => $values]);

    expect($total('Até R$ 300 mil'))->toBe(2)
        ->and($total('Tijolo "à vista"'))->toBe(1)
        ->and($total('Até R$ 300 mil', 'Outro'))->toBe(3)
        ->and($total('Nada'))->toBe(0);
});

it('never filters by an open question', function (): void {
    Form::factory()->create(['groups' => [['title' => null, 'fields' => [
        ['key' => 'nome', 'type' => 'text', 'label' => 'Nome'],
        ['key' => 'faixa', 'type' => 'select', 'label' => 'Faixa', 'options' => ['Baixa', 'Alta']],
    ]]]]);

    expect(ReportFilters::sanitize(['answer:nome' => ['Ana'], 'answer:faixa' => ['Alta']]))->toBe(['answer:faixa' => ['Alta']])
        ->and(ReportFilters::questions())->toHaveKey('faixa', 'Faixa')->not->toHaveKey('nome')
        ->and(ReportFilters::options()['answer:faixa'])->toBe(['label' => 'Faixa', 'options' => ['Baixa' => 'Baixa', 'Alta' => 'Alta']]);
});

it('never lists what was typed when a question is a choice in one form and open in another', function (): void {
    reportQuestion('contato', ['Email', 'Telefone']);
    Form::factory()->create(['groups' => [['title' => null, 'fields' => [['key' => 'contato', 'type' => 'tel', 'label' => 'Contato']]]]]);

    foreach (['Email', '(11) 91234-5678', '(11) 98765-4321'] as $value) {
        reportRequest('2026-12-10 09:00', ['data' => [['key' => 'contato', 'label' => 'Contato', 'value' => $value], ['key' => 'nome_antigo', 'label' => 'Nome', 'value' => 'Ana']]]);
    }

    $labels = fn (string $key): array => array_column(Reports::breakdown(ReportMetric::Submissions, ReportDimension::Answer, Period::resolve('30d'), answerKey: $key), 'value', 'label');

    expect($labels('contato'))->toBe(['Email' => 1, 'Outras respostas' => 2])
        ->and($labels('nome_antigo'))->toBe([]);
});

it('follows a visitor through the site when filtering by source', function (): void {
    reportVisit('a', '2026-12-20 10:00');
    reportVisit('a', '2026-12-20 10:02', ['path' => '/projetos/casa', 'route' => 'projects.show', 'source' => 'internal']);
    reportVisit('a', '2026-12-20 10:05', ['path' => '/contato', 'route' => 'contact', 'source' => 'internal']);
    reportVisit('b', '2026-12-20 12:00', ['source' => 'social']);

    $data = new DashboardData(Period::resolve('30d'), ['source' => ['search']]);

    expect(array_slice(array_column($data->funnel(), 'value'), 0, 3))->toBe([1, 1, 1])
        ->and($data->block(new Block('projects', 4, 'projects'))['rows'])->toHaveCount(1);
});

it('does not count internal navigation as a source', function (): void {
    reportVisit('a', '2026-12-20 10:00');
    reportVisit('a', '2026-12-20 10:02', ['source' => 'internal']);

    expect(array_column(Reports::breakdown(ReportMetric::Visitors, ReportDimension::Source, Period::resolve('30d')), 'key'))->toBe(['search']);
});

it('limits how far back a custom period goes', function (): void {
    expect(Period::resolve('custom', '0001-01-01', '9999-12-31')->key())->toBe('2016-12-21_2026-12-21')
        ->and(Period::resolve('custom', '2026-12-10', '2026-12-01')->key())->toBe('2026-12-01_2026-12-10');
});
