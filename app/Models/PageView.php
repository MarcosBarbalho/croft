<?php

namespace App\Models;

use App\Enums\DeviceType;
use App\Enums\TrafficSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Uma página aberta por um visitante (estatística própria, sem cookies nem IP).
 * `visitor` é um hash diário: liga as páginas de um mesmo dia, nada além disso.
 *
 * @property TrafficSource $source
 * @property DeviceType $device
 */
#[Fillable([
    'visitor', 'path', 'route', 'source', 'referrer_host', 'utm_source', 'utm_medium', 'utm_campaign',
    'device', 'browser', 'os', 'country', 'region', 'city', 'created_at',
])]
class PageView extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => TrafficSource::class,
            'device' => DeviceType::class,
        ];
    }
}
