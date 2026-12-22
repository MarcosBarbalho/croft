<?php

namespace App\Filament\Resources\ContactCategories;

use App\Filament\Resources\ContactCategories\Pages\ManageContactCategories;
use App\Models\ContactCategory;
use App\Models\Form;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Categorias do Contato: o visitante escolhe uma e vê o formulário ligado a ela.
 * Tela única com criação/edição em modal; a ordem é a do site (arrastar).
 */
class ContactCategoryResource extends Resource
{
    protected static ?string $model = ContactCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'contact-categories';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('forms.categories.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('forms.categories.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('forms.navigation_group');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('name')
                    ->label(__('forms.categories.name'))
                    ->helperText(__('forms.categories.name_help'))
                    ->required()
                    ->maxLength(40)
                    ->unique(ignoreRecord: true),
                TextInput::make('slug')
                    ->label(__('forms.categories.slug'))
                    ->helperText(__('forms.categories.slug_help'))
                    ->maxLength(60)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                    ->notIn([ContactCategory::OTHER_SLUG])
                    ->unique(ignoreRecord: true)
                    // Em branco na criação: gerado a partir do nome (ContactCategory::booted).
                    ->required(fn (string $operation): bool => $operation === 'edit'),
                Select::make('form_id')
                    ->label(__('forms.categories.form'))
                    ->helperText(__('forms.categories.form_help'))
                    ->placeholder(__('forms.categories.default_form'))
                    ->options(fn (): array => Form::query()->orderBy('name')->pluck('name', 'id')->all()),
                Toggle::make('is_visible')
                    ->label(__('forms.categories.visible'))
                    ->helperText(__('forms.categories.visible_help'))
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('form'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('forms.categories.name'))
                    ->searchable(),
                TextColumn::make('form.name')
                    ->label(__('forms.categories.form'))
                    ->placeholder(__('forms.categories.default_form')),
                IconColumn::make('is_visible')
                    ->label(__('forms.categories.visible'))
                    ->boolean(),
                TextColumn::make('submissions_count')
                    ->label(__('forms.submissions_count'))
                    ->counts('submissions'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageContactCategories::route('/'),
        ];
    }
}
