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

    public const MAX_TITLE_LENGTH = 60;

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

    /**
     * Quadro guardado nas preferências, ou null se não for válido. Dos quadros prontos
     * com view própria só valem o tamanho e a visibilidade. Uma pergunta que deixou de
     * ser de escolha é mantida, sem dados, para o cliente não perder o quadro.
     */
    public static function fromArray(mixed $data): ?self
    {
        if (! is_array($data) || ! is_string($data['id'] ?? null) || ! in_array($data['size'] ?? null, self::SIZES, true)) {
            return null;
        }

        $id = $data['id'];
        $isHidden = ($data['hidden'] ?? false) === true;
        $default = array_column(self::defaults(), null, 'id')[$id] ?? null;

        if ($default?->view !== null) {
            return new self($id, $data['size'], $default->view, hidden: $isHidden);
        }

        $metric = is_string($data['metric'] ?? null) ? ReportMetric::tryFrom($data['metric']) : null;
        $format = $data['format'] ?? null;

        if (($default === null && preg_match('/^c_[a-z0-9]{8}$/', $id) !== 1) || $metric === null || ! is_string($format) || ! in_array($format, self::FORMATS, true)) {
            return null;
        }

        $dimension = null;
        $answerKey = null;

        if ($format !== 'number') {
            $dimension = is_string($data['dimension'] ?? null) ? ReportDimension::tryFrom($data['dimension']) : null;

            if ($dimension === null || ! $dimension->supports($metric)) {
                return null;
            }

            if ($dimension === ReportDimension::Answer) {
                $answerKey = $data['answerKey'] ?? null;

                if (! is_string($answerKey) || preg_match('/^\w{1,100}$/', $answerKey) !== 1) {
                    return null;
                }
            }
        }

        $title = is_string($data['title'] ?? null) ? mb_substr(trim($data['title']), 0, self::MAX_TITLE_LENGTH) : '';

        return new self(
            $id,
            $data['size'],
            metric: $metric,
            dimension: $dimension,
            answerKey: $answerKey,
            filters: array_filter(ReportFilters::sanitize($data['filters'] ?? null), fn (string $key): bool => Reports::accepts($metric->table(), $key), ARRAY_FILTER_USE_KEY),
            format: $format,
            title: $title === '' ? null : $title,
            hidden: $isHidden,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'size' => $this->size,
            'hidden' => $this->hidden,
            ...($this->view !== null ? [] : [
                'metric' => $this->metric?->value,
                'dimension' => $this->dimension?->value,
                'answerKey' => $this->answerKey,
                'filters' => $this->filters,
                'format' => $this->format,
                'title' => $this->title,
            ]),
        ];
    }

    /**
     * Cópia com outro tamanho ou visibilidade.
     */
    public function with(?int $size = null, ?bool $hidden = null): self
    {
        return new self($this->id, $size ?? $this->size, $this->view, $this->metric, $this->dimension, $this->answerKey, $this->filters, $this->format, $this->title, $hidden ?? $this->hidden);
    }

    /**
     * Criado pelo usuário (os prontos só podem ser escondidos, não apagados).
     */
    public function isCustom(): bool
    {
        return str_starts_with($this->id, 'c_');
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

    /**
     * Explicação do quadro. Nos montados sobre o motor, vem da medida e da divisão.
     *
     * @return array<string, string>
     */
    public function info(): array
    {
        if ($this->view !== null) {
            /** @var array<string, string> $info */
            $info = __("dashboard-info.blocks.{$this->view}");

            return $info;
        }

        $info = ($this->metric ?? ReportMetric::Submissions)->info();

        if ($this->format === 'number' || $this->dimension === null) {
            return $info;
        }

        $split = Value::string(__("dashboard-info.dimensions.{$this->dimension->value}", ['question' => Reports::questionLabel((string) $this->answerKey)]));

        return ['what' => $info['what'], 'how' => $info['how'], 'split' => $split, 'read' => $info['read']];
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
