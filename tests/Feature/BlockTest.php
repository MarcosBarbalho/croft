<?php

use App\Models\DashboardPreference;
use App\Models\User;
use App\Support\Reports\Block;

/**
 * Leitura segura dos quadros guardados nas preferências.
 */
const VALID_BLOCK = ['id' => 'c_abcd1234', 'size' => 6, 'metric' => 'submissions', 'dimension' => 'source', 'format' => 'bars'];

it('reads a valid block and names it after the query', function (): void {
    $block = Block::fromArray([...VALID_BLOCK, 'filters' => ['category' => ['Reforma'], 'hack' => ['x']]]);

    expect($block?->title())->toBe('Pedidos recebidos por origem (Reforma)')
        ->and(Block::fromArray($block?->toArray()))->toEqual($block);
});

it('rejects blocks the engine cannot compute', function (mixed $change): void {
    expect(Block::fromArray(is_array($change) ? [...VALID_BLOCK, ...$change] : $change))->toBeNull();
})->with([
    'not a list' => ['abc'],
    'unknown metric' => [['metric' => 'profit']],
    'metric as a list' => [['metric' => ['submissions']]],
    'visitors by status' => [['metric' => 'visitors', 'dimension' => 'status']],
    'width outside the grid' => [['size' => 99]],
    'open question' => [['dimension' => 'answer', 'answerKey' => 'nome']],
    'question missing' => [['dimension' => 'answer']],
    'unknown format' => [['format' => 'pie']],
    'made-up id' => [['id' => '<script>']],
]);

it('adds a new standard block to an already customized dashboard', function (): void {
    $preference = DashboardPreference::factory()->for(User::factory()->owner())->create([
        'blocks' => [['id' => 'funnel', 'size' => 12, 'hidden' => false], ['id' => 'funnel', 'size' => 3], 'junk', ['id' => 'gone', 'size' => 3]],
    ]);

    $blocks = $preference->blockList();

    expect($blocks)->toHaveCount(count(Block::defaults()))
        ->and($blocks[0]->id)->toBe('funnel')
        ->and($blocks[0]->size)->toBe(12);
});
