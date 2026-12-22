<?php

namespace App\Models;

use App\Enums\NoticeChannel;
use App\Enums\NoticeError;
use App\Enums\NoticeStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Aviso de um novo pedido para um destino. No Telegram não há `recipient`: vale o
 * chat configurado na hora do envio.
 *
 * @property NoticeChannel $channel
 * @property ?string $recipient
 * @property NoticeStatus $status
 * @property ?NoticeError $error
 * @property ?Carbon $sent_at
 */
#[Fillable(['form_submission_id', 'channel', 'recipient', 'status', 'error', 'sent_at'])]
class SubmissionNotice extends Model
{
    /**
     * Espelha o default do banco, para o status já estar no model logo após o create.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => NoticeChannel::class,
            'status' => NoticeStatus::class,
            'error' => NoticeError::class,
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<FormSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'form_submission_id');
    }

    public function markAsSent(): void
    {
        $this->update(['status' => NoticeStatus::Sent, 'error' => null, 'sent_at' => now()]);
    }

    public function markAsFailed(NoticeError $error): void
    {
        $this->update(['status' => NoticeStatus::Failed, 'error' => $error]);
    }
}
