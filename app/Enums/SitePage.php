<?php

namespace App\Enums;

use App\Support\Pages\Sections\AboutTeaserSection;
use App\Support\Pages\Sections\ArchitectSection;
use App\Support\Pages\Sections\CarouselSection;
use App\Support\Pages\Sections\CtaCardSection;
use App\Support\Pages\Sections\PostsSection;
use App\Support\Pages\Sections\ProjectsSection;
use App\Support\Pages\Sections\SectionType;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Arr;

/**
 * Páginas do site com conteúdo editável. A lista e a ordem das seções de cada
 * página são fixas no código: o cliente edita o conteúdo e pode esconder seções.
 */
enum SitePage: string implements HasLabel
{
    case Home = 'home';

    public function getLabel(): string
    {
        return __("pages.names.{$this->value}");
    }

    /**
     * Seções da página, na ordem de exibição.
     *
     * @return array<string, SectionType>
     */
    public function sections(): array
    {
        return match ($this) {
            self::Home => [
                'hero' => new CarouselSection,
                'architect' => new ArchitectSection,
                'projects_cta' => new CtaCardSection(CtaCardVariant::Wide),
                'projects' => new ProjectsSection,
                'about_cta' => new CtaCardSection(CtaCardVariant::Accent),
                'about' => new AboutTeaserSection,
                'blog_cta' => new CtaCardSection(CtaCardVariant::Half),
                'blog' => new PostsSection,
            ],
        };
    }

    /**
     * Conteúdo inicial de uma seção: visível, com os textos do arquivo de tradução.
     *
     * @return array<string, mixed>
     */
    public function defaults(string $section): array
    {
        $empty = ['visible' => true, ...$this->sections()[$section]->emptyContent()];
        $texts = __("pages.defaults.{$this->value}.{$section}");

        /** @var array<string, mixed> $content */
        $content = array_replace($empty, Arr::only(is_array($texts) ? $texts : [], array_keys($empty)));

        return $content;
    }

    public function route(): string
    {
        return match ($this) {
            self::Home => 'home',
        };
    }
}
