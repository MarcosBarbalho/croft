<?php

namespace App\Filament\Resources\FormSubmissions;

use App\Enums\SubmissionStatus;
use App\Filament\Resources\FormSubmissions\Pages\ListFormSubmissions;
use App\Filament\Resources\FormSubmissions\Pages\ViewFormSubmission;
use App\Filament\Resources\FormSubmissions\RelationManagers\NotesRelationManager;
use App\Filament\Resources\FormSubmissions\Schemas\FormSubmissionInfolist;
use App\Filament\Resources\FormSubmissions\Tables\FormSubmissionsTable;
use App\Models\FormSubmission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Respostas dos formulários do Contato: tabela de triagem e detalhe com status,
 * valor do projeto, origem da visita, anotações e histórico.
 */
class FormSubmissionResource extends Resource
{
    protected static ?string $model = FormSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'submissions';

    public static function getModelLabel(): string
    {
        return __('submissions.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('submissions.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('forms.navigation_group');
    }

    /**
     * Quantas respostas ainda estão como "Novo".
     */
    public static function getNavigationBadge(): ?string
    {
        $count = FormSubmission::query()->where('status', SubmissionStatus::New)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return FormSubmissionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormSubmissionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            NotesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFormSubmissions::route('/'),
            'view' => ViewFormSubmission::route('/{record}'),
        ];
    }

    /**
     * Valor em centavos formatado em reais ("R$ 1.250.000,00").
     */
    public static function money(?int $cents): ?string
    {
        if ($cents === null) {
            return null;
        }

        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }
}
