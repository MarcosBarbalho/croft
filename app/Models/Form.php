<?php

namespace App\Models;

use Database\Factories\FormFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property list<array{key: string, label: string, type: string, required: bool, options?: list<string>}> $fields
 * @property int $version
 */
#[Fillable(['name', 'fields', 'notification_email'])]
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
        // Nova versão sempre que a definição dos campos muda.
        static::updating(function (Form $form): void {
            if ($form->isDirty('fields')) {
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
            'fields' => 'array',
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

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'fields', 'notification_email', 'version'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
