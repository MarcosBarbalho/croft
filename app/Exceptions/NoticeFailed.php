<?php

namespace App\Exceptions;

use App\Enums\NoticeError;
use RuntimeException;

/**
 * Falha ao entregar um aviso. Não guarda a exceção original: a mensagem dela pode
 * trazer a URL da API do Telegram, que contém o token, e iria para failed_jobs.
 */
class NoticeFailed extends RuntimeException
{
    public function __construct(public readonly NoticeError $error)
    {
        parent::__construct($error->value);
    }
}
