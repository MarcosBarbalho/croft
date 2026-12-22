<?php

namespace App\Support\Projects;

use App\Support\Embeds\EmbedThumbnails;
use App\Support\Embeds\EmbedUrl;
use App\Support\Images\SectionImage;
use App\Support\Value;

/**
 * Monta as linhas da galeria a partir dos itens do painel. As fotos seguidas
 * entram no ciclo de layouts (larga, par, deslocada); um vídeo ou um antes e depois
 * ocupa a própria linha e não avança o ciclo. Itens inválidos (sem arquivo, link não
 * suportado) são ignorados.
 */
final class ProjectGallery
{
    public const string PHOTO = 'photo';

    public const string VIDEO = 'video';

    public const string COMPARE = 'compare';

    /** Máximo de itens na galeria de um projeto. */
    public const int MAX_ITEMS = 24;

    /** @var list<array{layout: string, size: int}> */
    private const array CYCLE = [
        ['layout' => 'full', 'size' => 1],
        ['layout' => 'pair', 'size' => 2],
        ['layout' => 'offset', 'size' => 1],
    ];

    /**
     * @param  array<int|string, mixed>  $items
     * @return list<GalleryRow>
     */
    public static function rows(array $items): array
    {
        $rows = [];
        /** @var list<GalleryPhoto> $pending */
        $pending = [];
        $step = 0;

        foreach ($items as $item) {
            $type = is_array($item) ? ($item['type'] ?? null) : null;
            $data = is_array($item) && is_array($item['data'] ?? null) ? $item['data'] : [];

            if ($type === self::PHOTO && ($photo = self::photo($data)) !== null) {
                $pending[] = $photo;
            } elseif ($type === self::VIDEO && ($video = self::video($data)) !== null) {
                array_push($rows, ...self::photoRows($pending, $step));
                $pending = [];
                $rows[] = new GalleryRow('video', video: $video);
            } elseif ($type === self::COMPARE && ($compare = self::compare($data)) !== null) {
                array_push($rows, ...self::photoRows($pending, $step));
                $pending = [];
                $rows[] = new GalleryRow('compare', compare: $compare);
            }
        }

        return [...$rows, ...self::photoRows($pending, $step)];
    }

    /**
     * Distribui fotos seguidas no ciclo de layouts, continuando de $step.
     *
     * @param  list<GalleryPhoto>  $photos
     * @return list<GalleryRow>
     */
    private static function photoRows(array $photos, int &$step): array
    {
        $rows = [];

        while ($photos !== []) {
            $pattern = self::CYCLE[$step % count(self::CYCLE)];
            $chunk = array_splice($photos, 0, $pattern['size']);
            // Par sem a segunda foto vira foto deslocada.
            $layout = count($chunk) < $pattern['size'] ? 'offset' : $pattern['layout'];
            $rows[] = new GalleryRow($layout, $chunk);
            $step++;
        }

        return $rows;
    }

    /**
     * Baixa as miniaturas dos vídeos da galeria (feito ao salvar, para o site não
     * depender da plataforma de vídeo a cada visita).
     *
     * @param  mixed  $items  estado do Builder
     */
    public static function fetchThumbnails(mixed $items): void
    {
        foreach (is_array($items) ? $items : [] as $item) {
            if (is_array($item) && ($item['type'] ?? null) === self::VIDEO && is_array($item['data'] ?? null)) {
                $embed = EmbedUrl::parse(Value::nullableString($item['data']['url'] ?? null));

                if ($embed !== null) {
                    app(EmbedThumbnails::class)->fetch($embed);
                }
            }
        }
    }

    /**
     * @param  array<mixed>  $data
     */
    private static function photo(array $data): ?GalleryPhoto
    {
        $image = SectionImage::resolve($data['image'] ?? null);

        return $image === null ? null : new GalleryPhoto($image, Value::string($data['caption'] ?? null));
    }

    /**
     * Antes e depois a partir dos dados do painel (também usado pelo bloco do editor).
     *
     * @param  array<mixed>  $data
     */
    public static function compare(array $data): ?GalleryCompare
    {
        $before = SectionImage::resolve($data['before'] ?? null);
        $after = SectionImage::resolve($data['after'] ?? null);

        if ($before === null || $after === null) {
            return null;
        }

        return new GalleryCompare(
            before: $before,
            after: $after,
            beforeLabel: Value::string($data['before_label'] ?? null) ?: __('projects.gallery.before_default'),
            afterLabel: Value::string($data['after_label'] ?? null) ?: __('projects.gallery.after_default'),
            caption: Value::string($data['caption'] ?? null),
        );
    }

    /**
     * @param  array<mixed>  $data
     */
    private static function video(array $data): ?GalleryVideo
    {
        $embed = EmbedUrl::parse(Value::nullableString($data['url'] ?? null));

        if ($embed === null) {
            return null;
        }

        return new GalleryVideo(
            embed: $embed,
            thumbnailUrl: app(EmbedThumbnails::class)->url($embed),
            title: Value::string($data['title'] ?? null),
            text: Value::string($data['text'] ?? null),
            caption: Value::string($data['caption'] ?? null),
        );
    }
}
