<?php

namespace App\Support\Analytics;

use App\Support\Value;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Visitante anônimo: hash do IP e do navegador com um sal que muda todo dia. Liga
 * as páginas de um mesmo dia (e o envio do formulário à visita), sem cookie e sem
 * guardar o IP; no dia seguinte a mesma pessoa vira outro visitante.
 */
final class Visitor
{
    public static function hash(Request $request, ?Carbon $day = null): string
    {
        $day ??= now();

        return hash('sha256', implode('|', [
            Value::string(config('app.key')),
            $day->toDateString(),
            Value::string($request->ip()),
            Value::string($request->userAgent()),
        ]));
    }
}
