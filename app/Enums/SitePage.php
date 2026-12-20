<?php

namespace App\Enums;

use App\Support\Pages\Sections\AboutHeroSection;
use App\Support\Pages\Sections\AboutTeaserSection;
use App\Support\Pages\Sections\ArchitectSection;
use App\Support\Pages\Sections\AuthorBoxSection;
use App\Support\Pages\Sections\CarouselSection;
use App\Support\Pages\Sections\ContactIntroSection;
use App\Support\Pages\Sections\ContactSuccessSection;
use App\Support\Pages\Sections\CtaCardSection;
use App\Support\Pages\Sections\LegalTextSection;
use App\Support\Pages\Sections\ListingHeaderSection;
use App\Support\Pages\Sections\ManifestoSection;
use App\Support\Pages\Sections\NoteCardSection;
use App\Support\Pages\Sections\NumbersSection;
use App\Support\Pages\Sections\PageHeaderSection;
use App\Support\Pages\Sections\PhotoTrioSection;
use App\Support\Pages\Sections\PostsSection;
use App\Support\Pages\Sections\ProfileSection;
use App\Support\Pages\Sections\ProjectsSection;
use App\Support\Pages\Sections\SectionType;
use App\Support\Pages\Sections\StepsSection;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Arr;

/**
 * Páginas do site com conteúdo editável. A lista e a ordem das seções de cada
 * página são fixas no código: o cliente edita o conteúdo e pode esconder seções.
 */
enum SitePage: string implements HasLabel
{
    case Home = 'home';
    case About = 'about';
    case Contact = 'contact';
    case Privacy = 'privacy';
    case Projects = 'projects';
    case Blog = 'blog';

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
            self::About => [
                'hero' => (new AboutHeroSection)->fixed(),
                'manifesto' => new ManifestoSection,
                'numbers' => new NumbersSection,
                'profile' => new ProfileSection,
                'process' => new StepsSection,
                'behind_the_scenes' => new PhotoTrioSection,
            ],
            self::Contact => [
                'intro' => (new ContactIntroSection)->fixed(),
                'success' => (new ContactSuccessSection)->fixed(),
            ],
            self::Privacy => [
                'header' => (new PageHeaderSection)->fixed(),
                'content' => (new LegalTextSection)->fixed(),
                'questions' => new NoteCardSection,
            ],
            self::Projects => [
                'header' => (new ListingHeaderSection)->fixed(),
                'listing_cta' => new CtaCardSection(CtaCardVariant::Wide),
                'detail_cta' => new CtaCardSection(CtaCardVariant::Accent),
            ],
            self::Blog => [
                'header' => (new ListingHeaderSection)->fixed(),
                'listing_cta' => new CtaCardSection(CtaCardVariant::Wide),
                'author' => new AuthorBoxSection,
                'post_cta' => new CtaCardSection(CtaCardVariant::Half),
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
            self::About => 'about',
            self::Contact => 'contact',
            self::Privacy => 'privacy',
            self::Projects => 'projects.index',
            self::Blog => 'posts.index',
        };
    }
}
