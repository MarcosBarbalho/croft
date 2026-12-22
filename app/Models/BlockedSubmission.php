<?php

namespace App\Models;

use App\Enums\BlockReason;
use App\Enums\DeviceType;
use App\Support\Analytics\UserAgent;
use App\Support\Value;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Envio do Contato barrado pela proteção. Sem IP nem respostas.
 *
 * @property BlockReason $reason
 * @property ?DeviceType $device
 */
#[Fillable(['reason', 'category', 'device', 'country', 'created_at'])]
class BlockedSubmission extends Model
{
    public const UPDATED_AT = null;

    /**
     * Registra a tentativa barrada (nunca derruba a resposta ao visitante).
     */
    public static function record(BlockReason $reason, Request $request): void
    {
        rescue(function () use ($reason, $request): void {
            $country = strtoupper(Value::string($request->header('CF-IPCountry')));

            self::create([
                'reason' => $reason,
                'category' => Value::nullableString($request->input('category')),
                'device' => UserAgent::parse($request->userAgent())->device,
                'country' => preg_match('/^[A-Z]{2}$/', $country) === 1 && $country !== 'XX' ? $country : null,
                'created_at' => now(),
            ]);
        }, report: true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason' => BlockReason::class,
            'device' => DeviceType::class,
        ];
    }
}
