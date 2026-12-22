<?php

namespace App\Listeners;

use App\Settings\ColorHistorySettings;
use Spatie\LaravelSettings\Events\SavingSettings;

/**
 * Registra no log de auditoria cada alteração das configurações do site, com os
 * valores antes e depois (só das chaves que mudaram). Segredos entram mascarados.
 */
class LogSettingsChanges
{
    private const string MASK = '••••';

    public function handle(SavingSettings $event): void
    {
        // O histórico de cores acompanha a Aparência, que já registra a troca.
        if ($event->settings instanceof ColorHistorySettings) {
            return;
        }

        $old = collect($event->originalValues?->all() ?? []);
        $new = collect($event->properties->all());

        $changed = $new->keys()->filter(fn (string $key): bool => $old->get($key) != $new->get($key))->values();

        if ($changed->isEmpty()) {
            return;
        }

        $secrets = $event->settings::encrypted();
        $mask = fn (mixed $value, string $key): mixed => in_array($key, $secrets, true) && filled($value) ? self::MASK : $value;

        activity('default')
            ->event('updated')
            ->withProperties([
                'old' => $old->only($changed)->map($mask)->all(),
                'attributes' => $new->only($changed)->map($mask)->all(),
            ])
            ->log('settings.'.$event->settings::group());
    }
}
