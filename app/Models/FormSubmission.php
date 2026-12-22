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
 * A categoria escolhida no Contato é o "tipo do pedido" (`category_name` guarda o
 * nome da época, para o histórico não mudar se a categoria for renomeada).
 *
 * @property list<array{key: string, label: string, value: mixed}> $data
 */
#[Fillable(['form_id', 'form_version', 'contact_category_id', 'category_name', 'data', 'ip', 'consented_at'])]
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
            'consented_at' => 'datetime',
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

    /**
     * @return BelongsTo<ContactCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ContactCategory::class, 'contact_category_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['form_id', 'form_version', 'created_at']);
    }
}
