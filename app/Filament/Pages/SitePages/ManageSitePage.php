<?php

namespace App\Filament\Pages\SitePages;

use App\Enums\SitePage;
use App\Models\Page as PageContent;
use App\Support\Pages\Sections\SectionType;
use App\Support\Value;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\URL;

/**
 * Edição do conteúdo de uma página do site: uma caixa por seção, na ordem fixa do
 * código, com o interruptor "visível". Salvar grava o rascunho; o site só muda ao publicar.
 *
 * @property-read Schema $form
 */
abstract class ManageSitePage extends Page
{
    use HasUnsavedDataChangesAlert;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    abstract public static function sitePage(): SitePage;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('update', PageContent::class) ?? false;
    }

    public static function getNavigationGroup(): string
    {
        return __('pages.navigation_group');
    }

    public static function getNavigationLabel(): string
    {
        return static::sitePage()->getLabel();
    }

    public function getTitle(): string
    {
        return static::sitePage()->getLabel();
    }

    public function getSubheading(): string
    {
        $page = $this->record();

        return match (true) {
            $page->hasUnpublishedChanges() => __('pages.status.unpublished_changes'),
            $page->published_at !== null => __('pages.status.published_at', ['date' => $page->published_at->format('d/m/Y H:i')]),
            default => __('pages.status.defaults'),
        };
    }

    public function mount(): void
    {
        $this->form->fill($this->record()->draftContent());
    }

    public function form(Schema $schema): Schema
    {
        $page = static::sitePage();
        $sections = [];

        foreach ($page->sections() as $key => $type) {
            $sections[] = $this->sectionComponent($page, $key, $type);
        }

        return $schema->statePath('data')->components($sections);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label(__('pages.actions.save'))
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }

    /**
     * Grava o rascunho (o site no ar não muda).
     */
    #[Exposed]
    public function save(bool $notify = true): void
    {
        /** @var array<string, mixed> $data */
        $data = $this->form->getState();

        $this->record()->saveDraft($data);
        $this->rememberData();

        if ($notify) {
            Notification::make()->success()->title(__('pages.notifications.saved'))->send();
        }
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label(__('pages.actions.preview'))
                ->tooltip(__('pages.actions.preview_help'))
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn (): string => URL::temporarySignedRoute(static::sitePage()->route(), now()->addDay(), ['preview' => 1]))
                ->openUrlInNewTab(),
            Action::make('discard')
                ->label(__('pages.actions.discard'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription(__('pages.actions.discard_confirm'))
                ->visible(fn (): bool => $this->record()->hasUnpublishedChanges())
                ->action(function (): void {
                    $page = $this->record();
                    $page->discardDraft();
                    $this->form->fill($page->draftContent());
                    $this->rememberData();

                    Notification::make()->success()->title(__('pages.notifications.discarded'))->send();
                }),
            Action::make('publish')
                ->label(__('pages.actions.publish'))
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->requiresConfirmation()
                ->modalDescription(__('pages.actions.publish_confirm'))
                ->action(function (): void {
                    $this->save(notify: false);
                    $this->record()->publish();

                    Notification::make()->success()->title(__('pages.notifications.published'))->send();
                }),
        ];
    }

    private function record(): PageContent
    {
        return PageContent::for(static::sitePage());
    }

    private function sectionComponent(SitePage $page, string $key, SectionType $type): Section
    {
        return Section::make(__("pages.sections.{$page->value}.{$key}"))
            ->description(fn (): ?string => $type->isAvailable() ? null : Value::string(__('pages.section_unavailable')))
            ->statePath($key)
            ->collapsible()
            ->columnSpanFull()
            ->schema([
                // Seções fixas não têm o interruptor: aparecem sempre.
                ...($type->isHideable() ? [Toggle::make('visible')->label(__('pages.fields.visible'))] : []),
                ...$type->fields(),
            ]);
    }
}
