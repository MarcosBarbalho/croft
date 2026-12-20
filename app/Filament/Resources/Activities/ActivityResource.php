<?php

namespace App\Filament\Resources\Activities;

use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Activities\Schemas\ActivityInfolist;
use App\Filament\Resources\Activities\Tables\ActivitiesTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Lang;
use Spatie\Activitylog\Models\Activity;

/**
 * Log de auditoria, somente leitura (acesso controlado pela ActivityPolicy).
 */
class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 100;

    public static function getModelLabel(): string
    {
        return __('activities.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('activities.plural');
    }

    public static function infolist(Schema $schema): Schema
    {
        return ActivityInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActivitiesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
        ];
    }

    /**
     * Rótulo traduzido do evento (login, updated...), caindo no valor bruto se não houver tradução.
     */
    public static function eventLabel(?string $event): string
    {
        $key = "activities.events.{$event}";

        return Lang::has($key) ? __($key) : (string) $event;
    }

    /**
     * "Usuário #3" a partir do subject_type/subject_id.
     */
    public static function subjectLabel(Activity $activity): ?string
    {
        if ($activity->subject_type === null) {
            return null;
        }

        return class_basename($activity->subject_type).' #'.$activity->subject_id;
    }
}
