<?php

namespace App\Models;

use Database\Factories\FormSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Resposta enviada por um visitante. Imutável: só pode ser vista e excluída.
 *
 * @property list<array{key: string, label: string, value: mixed}> $data
 */
#[Fillable(['form_id', 'form_version', 'data', 'ip'])]
class FormSubmission extends Model
{
    /** @use HasFactory<FormSubmissionFactory> */
    use HasFactory, LogsActivity;

    public const UPDATED_AT = null;

    /**
     * Só a exclusão é auditada; o envio vem de visitantes e já é o próprio registro.
     *
     * @var list<string>
     */
    protected static array $recordEvents = ['deleted'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
            'form_version' => 'integer',
        ];
    }

    /**
     * Inclui formulários na lixeira, para as respostas continuarem legíveis.
     *
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class)->withTrashed();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['form_id', 'form_version', 'created_at']);
    }
}
