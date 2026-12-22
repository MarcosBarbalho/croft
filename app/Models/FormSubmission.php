<?php

namespace App\Models;

use App\Enums\DeviceType;
use App\Enums\SubmissionStatus;
use App\Enums\TrafficSource;
use Database\Factories\FormSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
 * @property ?int $project_value valor do projeto em centavos, informado ao fechar
 * @property ?TrafficSource $source
 * @property ?DeviceType $device
 */
#[Fillable([
    'form_id', 'form_version', 'contact_category_id', 'category_name', 'status', 'status_changed_at', 'contacted_at', 'project_value',
    'data', 'ip', 'consented_at', 'source', 'referrer_host', 'utm_source', 'utm_medium', 'utm_campaign',
    'landing_path', 'pages_viewed', 'minutes_to_submit', 'device', 'country', 'city',
])]
class FormSubmission extends Model
{
    /** Dias sem mudança de status para um pedido em aberto contar como parado. */
    public const STALLED_DAYS = 30;

    /** Chaves da pergunta sobre a cidade do projeto. */
    public const CITY_KEYS = ['cidade', 'city', 'cidade_do_imovel', 'cidade_da_obra', 'cidade_do_projeto'];

    /** @use HasFactory<FormSubmissionFactory> */
    use HasFactory, LogsActivity;

    public const UPDATED_AT = null;

    /**
     * A triagem (status e valor) e a exclusão são auditadas; o envio vem de visitantes
     * e já é o próprio registro.
     *
     * @var list<string>
     */
    protected static array $recordEvents = ['updated', 'deleted'];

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
            'project_value' => 'integer',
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

    /**
     * Avisos deste pedido (email e Telegram), na ordem em que foram criados.
     *
     * @return HasMany<SubmissionNotice, $this>
     */
    public function notices(): HasMany
    {
        return $this->hasMany(SubmissionNotice::class)->orderBy('id');
    }

    /**
     * Muda o status da triagem. Sair de "Novo" pela primeira vez marca a primeira
     * resposta; o valor do projeto só é gravado ao fechar (pode ficar em branco).
     */
    public function moveTo(SubmissionStatus $status, ?int $projectValue = null): void
    {
        if ($status !== $this->status) {
            $this->status = $status;
            $this->status_changed_at = now();
        }

        if ($status !== SubmissionStatus::New && $this->contacted_at === null) {
            $this->contacted_at = now();
        }

        if ($status === SubmissionStatus::Closed) {
            $this->project_value = $projectValue;
        }

        $this->save();
    }

    /**
     * Nome de quem enviou: a resposta "Nome" (ou a primeira cuja chave começa com "nome").
     */
    public function contactName(): ?string
    {
        foreach ($this->data as $answer) {
            if (in_array($answer['key'], ['nome', 'name'], true) || str_starts_with($answer['key'], 'nome')) {
                return is_string($answer['value']) && $answer['value'] !== '' ? $answer['value'] : null;
            }
        }

        return null;
    }

    /**
     * Email de quem enviou: a primeira resposta que é um email válido.
     */
    public function contactEmail(): ?string
    {
        foreach ($this->data as $answer) {
            if (is_string($answer['value']) && filter_var($answer['value'], FILTER_VALIDATE_EMAIL) !== false) {
                return $answer['value'];
            }
        }

        return null;
    }

    /**
     * Primeira resposta de texto a uma destas perguntas. A chave precisa ser exata
     * (aceita o sufixo de repetição, "cidade_2"): "Nome e telefone" não vale como nome.
     *
     * @param  list<string>  $keys
     */
    public function answerTo(array $keys): ?string
    {
        foreach ($this->data as $answer) {
            $key = preg_replace('/_\d+$/', '', $answer['key']);

            if (in_array($key, $keys, true) && is_string($answer['value']) && $answer['value'] !== '') {
                return $answer['value'];
            }
        }

        return null;
    }

    /**
     * Sem mudança de status há mais de STALLED_DAYS dias.
     *
     * @param  Builder<FormSubmission>  $query
     */
    #[Scope]
    protected function stalled(Builder $query): void
    {
        $query->whereRaw('COALESCE(status_changed_at, created_at) < ?', [now()->subDays(self::STALLED_DAYS)]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'project_value', 'form_id', 'form_version', 'created_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
