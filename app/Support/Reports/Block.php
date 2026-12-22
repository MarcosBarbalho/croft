<?php

namespace App\Support\Reports;

use App\Enums\ReportDimension;
use App\Enums\ReportMetric;
use App\Support\Value;

/**
 * Quadro da visão geral do dashboard. Os prontos têm uma view própria (`view`); os
 * demais são consultas ao motor (medida × divisão × filtros × formato). O tamanho é a
 * quantidade de colunas, em uma grade de 12.
 *
 * @phpstan-import-type Filters from Reports
 */
final readonly class Block
{
    public const FORMATS = ['bars', 'columns', 'table', 'number'];

    public const SIZES = [3, 4, 6, 8, 12];

    public const BUDGET_KEY = 'faixa_de_investimento';

    /**
     * @param  Filters  $filters
     */
    public function __construct(
        public string $id,
        public int $size,
        public ?string $view = null,
        public ?ReportMetric $metric = null,
        public ?ReportDimension $dimension = null,
        public ?string $answerKey = null,
        public array $filters = [],
        public string $format = 'bars',
        public ?string $title = null,
        public bool $hidden = false,
    ) {}

    /**
     * Quadros padrão, na ordem da tela. Cada linha soma 12 colunas.
     *
     * @return list<self>
     */
    public static function defaults(): array
    {
        return [
            new self('timeline', 6, 'timeline'),
            new self('funnel', 3, 'funnel'),
            new self('categories', 3, 'categories'),
            new self('sources', 6, 'sources'),
            self::answers('budget', 3, self::BUDGET_KEY),
            self::answers('known_from', 3, 'como_nos_conheceu', 'columns'),
            new self('devices', 4, 'devices'),
            new self('weekday', 4, metric: ReportMetric::Submissions, dimension: ReportDimension::Weekday, format: 'columns', title: self::defaultTitle('weekday')),
            new self('statuses', 4, 'statuses'),
            new self('projects', 4, 'projects'),
            new self('posts', 4, 'posts'),
            self::answers('project_city', 4, 'cidade'),
            new self('latest', 12, 'latest'),
        ];
    }

    public function title(): string
    {
        return $this->title ?? ($this->view === null ? $this->autoTitle() : self::defaultTitle($this->id));
    }

    /**
     * Nome a partir da consulta: "Pedidos recebidos por origem (Reforma)".
     */
    public function autoTitle(): string
    {
        $filters = $this->filterLabels();

        return $this->query().($filters === '' ? '' : " ({$filters})");
    }

    /**
     * O que o quadro consulta: "Pedidos recebidos por origem".
     */
    public function query(): string
    {
        $metric = $this->metric?->getLabel() ?? '';

        if ($this->format === 'number' || $this->dimension === null) {
            return $metric;
        }

        $dimension = $this->dimension === ReportDimension::Answer
            ? '"'.Reports::questionLabel((string) $this->answerKey).'"'
            : mb_strtolower($this->dimension->getLabel());

        return Value::string(__('reports.blocks.by', ['metric' => $metric, 'dimension' => $dimension]));
    }

    /**
     * Medidas que o quadro mostra, para avisar quando um filtro não vale para elas.
     *
     * @return list<ReportMetric>
     */
    public function metrics(): array
    {
        return match ($this->view) {
            null => [$this->metric ?? ReportMetric::Submissions],
            'timeline', 'funnel', 'sources', 'devices' => [ReportMetric::Visitors, ReportMetric::Submissions],
            'projects', 'posts' => [ReportMetric::Visitors],
            default => [ReportMetric::Submissions],
        };
    }

    public function filterLabels(): string
    {
        return implode(', ', Reports::filterLabels($this->filters));
    }

    private static function answers(string $id, int $size, string $key, string $format = 'bars'): self
    {
        return new self($id, $size, metric: ReportMetric::Submissions, dimension: ReportDimension::Answer, answerKey: $key, format: $format, title: self::defaultTitle($id));
    }

    private static function defaultTitle(string $id): string
    {
        return Value::string(__("reports.blocks.titles.{$id}"));
    }
}
