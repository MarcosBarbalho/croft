<?php

namespace App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks;

use App\Models\Project;
use App\Support\Value;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;

/**
 * Card de um projeto do portfólio no meio do texto. Guarda só o id; projeto
 * despublicado ou excluído some sem quebrar o texto.
 */
class ProjectBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'project';
    }

    public static function getLabel(): string
    {
        return __('rich-content.project.label');
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::BuildingOffice2;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalDescription(__('rich-content.project.description'))
            ->schema([
                Select::make('project_id')
                    ->label(__('rich-content.project.project'))
                    ->options(fn (): array => Project::query()->orderBy('title')->pluck('title', 'id')->all())
                    ->searchable()
                    ->required(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function getPreviewLabel(array $config): string
    {
        $title = Project::query()->whereKey(Value::int($config['project_id'] ?? null))->value('title');

        return static::getLabel().(is_string($title) ? ": {$title}" : '');
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function toPreviewHtml(array $config): string
    {
        return '';
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $data
     */
    public static function toHtml(array $config, array $data): string
    {
        $project = Project::published()->whereKey(Value::int($config['project_id'] ?? null))->first();

        return $project === null ? '' : view('rich-content.project', ['project' => $project])->render();
    }
}
