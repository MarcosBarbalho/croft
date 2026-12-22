<?php

use App\Filament\Resources\ContactCategories\Pages\ManageContactCategories;
use App\Models\ContactCategory;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->owner()->create());
});

it('creates a category linked to a form, at the end of the list', function (): void {
    $form = Form::factory()->create(['name' => 'Paisagismo']);

    Livewire::test(ManageContactCategories::class)
        ->callAction('create', ['name' => 'Paisagismo', 'form_id' => $form->id, 'is_visible' => true])
        ->assertHasNoFormErrors();

    $category = ContactCategory::where('name', 'Paisagismo')->sole();

    expect($category->slug)->toBe('paisagismo')
        ->and($category->form_id)->toBe($form->id)
        ->and($category->sort)->toBe(ContactCategory::max('sort'));
});

it('reserves the slug of the "Outro" option', function (): void {
    Livewire::test(ManageContactCategories::class)
        ->callAction('create', ['name' => 'Diversos', 'slug' => ContactCategory::OTHER_SLUG])
        ->assertHasFormErrors(['slug']);
});

it('only lets categories without answers be deleted', function (): void {
    $used = ContactCategory::where('slug', 'reforma')->sole();
    FormSubmission::factory()->create(['contact_category_id' => $used->id, 'category_name' => $used->name]);
    $unused = ContactCategory::where('slug', 'residencial')->sole();

    Livewire::test(ManageContactCategories::class)
        ->assertActionHidden(TestAction::make('delete')->table($used))
        ->callAction(TestAction::make('delete')->table($unused));

    expect(ContactCategory::where('slug', 'residencial')->exists())->toBeFalse()
        ->and(ContactCategory::where('slug', 'reforma')->exists())->toBeTrue();
});
