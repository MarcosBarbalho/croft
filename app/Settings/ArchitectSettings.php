<?php

namespace App\Settings;

use App\Support\Images\ResponsiveImage;
use App\Support\Images\SectionImage;
use Spatie\LaravelSettings\Settings;

/**
 * Arquiteto responsável, editado uma vez e usado na home, no Sobre e na caixa do
 * autor dos posts. As redes sociais vêm de Site → Contato.
 */
class ArchitectSettings extends Settings
{
    public string $name;

    /** Ex.: "Arquiteto e urbanista". */
    public ?string $role;

    /** Ex.: "CAU A123456-7". */
    public ?string $registration;

    /** Texto curto para a caixa do autor nos posts. */
    public ?string $short_bio;

    /**
     * Só phpstan-var: o laravel-settings lê a tag var comum para converter tipos.
     *
     * @phpstan-var array<string, mixed>
     */
    public array $photo;

    public static function group(): string
    {
        return 'architect';
    }

    public function photoImage(): ?ResponsiveImage
    {
        return SectionImage::resolve($this->photo);
    }

    /**
     * "Arquiteto e urbanista · CAU A123456-7", sem as partes vazias.
     */
    public function credentials(): string
    {
        return collect([$this->role, $this->registration])->filter()->implode(' · ');
    }
}
