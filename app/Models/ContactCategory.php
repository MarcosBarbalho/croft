<?php

namespace App\Models;

use App\Support\Value;
use Database\Factories\ContactCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Categoria do Contato (Residencial, Reforma…). O visitante escolhe uma e vê o
 * formulário ligado a ela; sem formulário próprio, vale o formulário padrão.
 *
 * @property string $name
 * @property string $slug
 * @property int $sort
 * @property bool $is_visible
 */
#[Fillable(['name', 'slug', 'form_id', 'sort', 'is_visible'])]
class ContactCategory extends Model
{
    /** @use HasFactory<ContactCategoryFactory> */
    use HasFactory, LogsActivity;

    /** Escolha "Outro" no site (formulário padrão); reservado, nenhuma categoria usa. */
    public const string OTHER_SLUG = 'outro';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_visible' => true,
    ];

    protected static function booted(): void
    {
        // Slug em branco: gerado do nome. Novas categorias entram no fim da lista.
        static::creating(function (ContactCategory $category): void {
            $category->slug = filled($category->slug) ? $category->slug : Str::slug($category->name);
            $category->sort = $category->sort ?: Value::int(static::query()->max('sort')) + 1;
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /**
     * Formulário próprio (formulários na lixeira não contam).
     *
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    /**
     * @return HasMany<FormSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    /**
     * Visíveis, na ordem definida no painel.
     *
     * @param  Builder<ContactCategory>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_visible', true)->orderBy('sort')->orderBy('id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'form_id', 'is_visible'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
