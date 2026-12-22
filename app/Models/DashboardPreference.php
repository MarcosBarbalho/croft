<?php

namespace App\Models;

use App\Support\Reports\Block;
use App\Support\Reports\ReportFilters;
use App\Support\Reports\Reports;
use Database\Factories\DashboardPreferenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Preferências do dashboard de um usuário: os quadros da visão geral e as buscas
 * salvas. São pessoais, por isso não vão para a auditoria.
 *
 * @phpstan-import-type Filters from Reports
 *
 * @property ?array<mixed> $blocks
 * @property ?array<mixed> $searches
 */
#[Fillable(['blocks', 'searches'])]
class DashboardPreference extends Model
{
    /** @use HasFactory<DashboardPreferenceFactory> */
    use HasFactory;

    public const MAX_SEARCHES = 10;

    public const MAX_CUSTOM_BLOCKS = 20;

    public const MAX_NAME_LENGTH = 60;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'blocks' => 'array',
            'searches' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Preferências do usuário, ou as padrão (só vão para o banco quando algo é salvo).
     */
    public static function for(User $user): self
    {
        return $user->dashboardPreference()->first() ?? $user->dashboardPreference()->make();
    }

    /**
     * Quadros da visão geral, na ordem do usuário. Os inválidos e repetidos saem; um
     * quadro pronto que falte (criado depois da personalização) entra no fim.
     *
     * @return list<Block>
     */
    public function blockList(): array
    {
        $blocks = [];

        foreach ($this->blocks ?? [] as $data) {
            $block = Block::fromArray($data);

            if ($block !== null) {
                $blocks[$block->id] ??= $block;
            }
        }

        foreach (Block::defaults() as $default) {
            $blocks[$default->id] ??= $default;
        }

        return array_values($blocks);
    }

    /**
     * @param  list<Block>  $blocks
     */
    public function saveBlocks(array $blocks): void
    {
        $this->blocks = array_map(fn (Block $block): array => $block->toArray(), $blocks);
        $this->save();
    }

    /**
     * Buscas salvas, sem as que não são mais válidas.
     *
     * @return list<array{name: string, filters: Filters}>
     */
    public function savedSearches(): array
    {
        $searches = [];

        foreach ($this->searches ?? [] as $search) {
            $filters = is_array($search) ? ReportFilters::sanitize($search['filters'] ?? null) : [];

            if (is_array($search) && is_string($search['name'] ?? null) && $filters !== []) {
                $searches[] = ['name' => $search['name'], 'filters' => $filters];
            }
        }

        return $searches;
    }
}
