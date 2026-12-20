<?php

namespace App\Support\Pages\Sections;

use Filament\Schemas\Components\Component;

/**
 * Um tipo de seção de página: os campos que o cliente edita, a estrutura dos
 * valores e a view que exibe. Os textos iniciais de cada seção ficam em
 * lang/{locale}/pages.php (defaults.{página}.{seção}).
 */
abstract class SectionType
{
    /** Seções fixas (ex.: cabeçalho das listagens) não têm o interruptor "visível". */
    private bool $hideable = true;

    /**
     * Marca a seção como fixa: sempre visível.
     */
    public function fixed(): static
    {
        $this->hideable = false;

        return $this;
    }

    public function isHideable(): bool
    {
        return $this->hideable;
    }

    abstract public function view(): string;

    /**
     * Campos do painel, relativos à seção (o motor adiciona o "visível").
     *
     * @return array<Component>
     */
    abstract public function fields(): array;

    /**
     * Todos os campos da seção com o valor vazio. Campos fora desta lista são descartados.
     *
     * @return array<string, mixed>
     */
    abstract public function emptyContent(): array;

    /**
     * A seção depende de algo desligado no painel (ex.: página do blog)?
     */
    public function isAvailable(): bool
    {
        return true;
    }

    /**
     * Dados para a view; seções com conteúdo do banco (projetos, posts) completam aqui.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function viewData(array $content): array
    {
        return $content;
    }
}
