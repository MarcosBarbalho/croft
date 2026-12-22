<?php

namespace App\Models;

use App\Settings\ContactSettings;
use App\Support\Forms\FormFields;
use Database\Factories\FormFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Formulário de triagem. Os campos ficam em grupos numerados; a estrutura é
 * normalizada por App\Support\Forms\FormFields (chaves estáveis, opções limpas).
 *
 * @property list<array{title: ?string, fields: list<array<string, mixed>>}> $groups
 * @property int $version
 */
#[Fillable(['name', 'groups', 'notification_email'])]
class Form extends Model
{
    /** @use HasFactory<FormFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * Espelha o default do banco, para a versão já estar no model logo após o create.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'version' => 1,
    ];

    protected static function booted(): void
    {
        static::saving(function (Form $form): void {
            $form->groups = FormFields::normalize($form->groups ?? []);
        });

        // Nova versão sempre que a definição dos campos muda.
        static::updating(function (Form $form): void {
            if ($form->isDirty('groups')) {
                $form->version++;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'groups' => 'array',
            'version' => 'integer',
        ];
    }

    /**
     * @return HasMany<FormSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    /**
     * Todos os campos, na ordem, sem os grupos.
     *
     * @return list<array<string, mixed>>
     */
    public function fields(): array
    {
        return FormFields::flatten($this->groups ?? []);
    }

    /**
     * Categorias do Contato que usam este formulário.
     *
     * @return HasMany<ContactCategory, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(ContactCategory::class);
    }

    /**
     * Em uso no site: é o formulário padrão ou está ligado a alguma categoria.
     */
    public function isInUse(): bool
    {
        return app(ContactSettings::class)->form_id === $this->id || $this->categories()->exists();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'groups', 'notification_email', 'version'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
