<?php

namespace App\Support\Reports;

use App\Enums\ReportMetric;
use App\Support\Value;
use Illuminate\Support\Facades\DB;

/**
 * Cor de cada tipo de pedido nos gráficos. A cor segue a categoria, nunca a posição
 * no ranking: cada uma ocupa um lugar na paleta pela ordem em que apareceu nos
 * pedidos, então não muda entre abas, períodos ou quando surge uma categoria nova.
 * As cores (--tdash-cat-*) ficam nos estilos do dashboard, para os dois temas.
 */
final class CategoryColors
{
    public const SLOTS = 8;

    public const REST = 'var(--tdash-cat-rest)';

    /**
     * Lugar na paleta (1 a 8) das categorias exibidas juntas. Com mais de 8 categorias
     * no histórico, duas exibidas podem cair no mesmo lugar: a mais nova usa o próximo
     * livre.
     *
     * @param  list<string>  $categories  chaves das categorias; '' = sem categoria
     * @return array<string, int>
     */
    public static function slots(array $categories): array
    {
        $order = DB::table(ReportMetric::SUBMISSIONS)
            ->groupBy('category_name')
            ->orderByRaw('MIN(id)')
            ->pluck('category_name')
            ->map(fn (mixed $name): string => Value::string($name ?? ''))
            ->all();
        $slots = [];

        foreach ($order as $position => $category) {
            if (! in_array($category, $categories, true)) {
                continue;
            }

            $slot = $position % self::SLOTS;

            while (in_array($slot + 1, $slots, true) && count($slots) < self::SLOTS) {
                $slot = ($slot + 1) % self::SLOTS;
            }

            $slots[$category] = $slot + 1;
        }

        return $slots;
    }

    public static function css(?int $slot): string
    {
        return $slot === null ? self::REST : "var(--tdash-cat-{$slot})";
    }
}
