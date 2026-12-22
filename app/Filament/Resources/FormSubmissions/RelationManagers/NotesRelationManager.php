<?php

namespace App\Filament\Resources\FormSubmissions\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Anotações internas na página da resposta. Qualquer usuário do painel escreve;
 * só quem escreveu (ou o Suporte) edita e exclui (SubmissionNotePolicy).
 */
class NotesRelationManager extends RelationManager
{
    protected static string $relationship = 'notes';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('submissions.notes.title');
    }

    /**
     * Na página de visualização a lista seria só leitura; as anotações são a exceção.
     */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('body')
                ->label(__('submissions.notes.body'))
                ->required()
                ->rows(4)
                ->maxLength(5000)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('submissions.notes.model'))
            ->emptyStateHeading(__('submissions.notes.empty'))
            ->defaultSort('created_at', 'desc')
            ->paginated(false)
            ->columns([
                TextColumn::make('body')
                    ->label(__('submissions.notes.body'))
                    ->wrap(),
                TextColumn::make('user.name')
                    ->label(__('submissions.notes.author'))
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label(__('submissions.notes.created_at'))
                    ->dateTime('d/m/Y H:i'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateDataUsing(fn (array $data): array => [...$data, 'user_id' => auth()->id()]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
