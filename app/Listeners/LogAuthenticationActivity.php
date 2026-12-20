<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Registra login, logout e tentativas de login com falha no log de auditoria.
 */
class LogAuthenticationActivity
{
    public const string LOG_NAME = 'auth';

    public function __construct(private Request $request) {}

    public function handle(Login|Logout|Failed $event): void
    {
        $properties = ['ip' => $this->request->ip()];

        if ($event instanceof Failed) {
            $properties['email'] = $event->credentials['email'] ?? null;
        }

        $logger = activity(self::LOG_NAME)
            ->event($this->eventName($event))
            ->withProperties($properties);

        // Na falha, quem tentou é desconhecido: a conta (se existir) vira o alvo, não o autor.
        if ($event->user instanceof Model && $event instanceof Failed) {
            $logger->performedOn($event->user);
        } elseif ($event->user instanceof Model) {
            $logger->causedBy($event->user);
        }

        $logger->log($this->eventName($event));
    }

    private function eventName(Login|Logout|Failed $event): string
    {
        return match (true) {
            $event instanceof Login => 'login',
            $event instanceof Logout => 'logout',
            $event instanceof Failed => 'login_failed',
        };
    }
}
