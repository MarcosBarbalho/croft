<?php

namespace App\Models;

use App\Enums\DeviceType;
use App\Enums\SubmissionStatus;
use App\Enums\TrafficSource;
use Database\Factories\FormSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Resposta enviada por um visitante. As respostas são imutáveis; a triagem só
 * acompanha o status e as anotações internas. A categoria escolhida no Contato é o
 * "tipo do pedido" (`category_name` guarda o nome da época, para o histórico não
 * mudar se a categoria for renomeada). A origem (source, UTM, página de entrada,
 * páginas vistas, minutos até o envio) vem das visitas do mesmo dia.
 *
 * @property list<array{key: string, label: string, value: mixed}> $data
 * @property SubmissionStatus $status
 * @property ?Carbon $status_changed_at
 * @property ?Carbon $contacted_at
 * @property ?TrafficSource $source
 * @property ?DeviceType $device
 */
#[Fillable([
    'form_id', 'form_version', 'contact_category_id', 'category_name', 'status', 'status_changed_at', 'contacted_at',
    'data', 'ip', 'consented_at', 'source', 'referrer_host', 'utm_source', 'utm_medium', 'utm_campaign',
    'landing_path', 'pages_viewed', 'minutes_to_submit', 'device', 'country', 'city',
])]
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
     * Espelha o default do banco, para o status já estar no model logo após o create.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'new',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
            'form_version' => 'integer',
            'consented_at' => 'datetime',
            'status' => SubmissionStatus::class,
            'status_changed_at' => 'datetime',
            'contacted_at' => 'datetime',
            'source' => TrafficSource::class,
            'device' => DeviceType::class,
            'pages_viewed' => 'integer',
            'minutes_to_submit' => 'integer',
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

    /**
     * @return HasMany<SubmissionNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(SubmissionNote::class)->latest();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['form_id', 'form_version', 'created_at']);
    }
}
