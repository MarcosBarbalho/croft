<?php

namespace App\Enums;

/**
 * Formatos dos cards de chamada da home.
 */
enum CtaCardVariant: string
{
    /** Largura total, com foto de fundo. */
    case Wide = 'wide';

    /** Sem foto, na cor de destaque suave, deslocado à direita. */
    case Accent = 'accent';

    /** Meia largura, com foto de fundo, deslocado à esquerda. */
    case Half = 'half';

    public function hasImage(): bool
    {
        return $this !== self::Accent;
    }
}
