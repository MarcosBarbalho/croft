<?php

namespace App\Listeners;

use App\Settings\ColorHistorySettings;
use Spatie\LaravelSettings\Events\SavingSettings;

/**
 * Registra no log de auditoria cada alteração das configurações do site, com os
 * valores antes e depois (só das chaves que mudaram).
 */
class LogSettingsChanges
{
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

        activity('default')
            ->event('updated')
            ->withProperties([
                'old' => $old->only($changed)->all(),
                'attributes' => $new->only($changed)->all(),
            ])
            ->log('settings.'.$event->settings::group());
    }
}
