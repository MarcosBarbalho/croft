<?php

namespace App\Support\Images;

use App\Enums\FocalPoint;
use App\Models\StoredImage;
use App\Support\Value;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;

/**
 * Fotos dos espaços fixos das páginas: convertidas para WebP em vários tamanhos.
 *
 * O arquivo principal se chama "pages/{uuid}-{largura}.webp"; as versões menores,
 * "pages/{uuid}-{640|1280}.webp", existem só quando menores que o principal. Assim o
 * srcset sai do próprio nome, sem consultar o disco.
 */
class SectionImage
{
    public const string DISK = 'public';

    public const string DIRECTORY = 'pages';

    private const int MAX_WIDTH = 2400;

    /** @var list<int> */
    private const array WIDTHS = [640, 1280];

    private const string PATTERN = '#^'.self::DIRECTORY.'/([0-9a-f-]{36})-(\d+)\.webp$#';

    /**
     * Um arquivo idêntico a outro já enviado reaproveita os WebP existentes.
     */
    public function store(UploadedFile $file): string
    {
        return StoredImage::reuseOrStore(self::DIRECTORY, self::DISK, $file, $this->process(...));
    }

    private function process(UploadedFile $file): string
    {
        $uuid = (string) Str::uuid();
        $main = $this->convert($file->getRealPath(), self::MAX_WIDTH);
        $mainWidth = Image::load($main)->getWidth();

        $path = self::DIRECTORY."/{$uuid}-{$mainWidth}.webp";
        Storage::disk(self::DISK)->put($path, (string) file_get_contents($main));

        foreach (self::WIDTHS as $width) {
            if ($width < $mainWidth) {
                $variant = $this->convert($main, $width);
                Storage::disk(self::DISK)->put(self::DIRECTORY."/{$uuid}-{$width}.webp", (string) file_get_contents($variant));
                @unlink($variant);
            }
        }

        @unlink($main);

        return $path;
    }

    /**
     * Imagem pronta para exibir a partir do valor salvo na seção
     * (['path' => ..., 'alt' => ..., 'focus' => ...]). Caminhos inválidos viram null.
     */
    public static function resolve(mixed $value): ?ResponsiveImage
    {
        if (! is_array($value)) {
            return null;
        }

        $path = self::firstFile($value['path'] ?? null);

        if (! is_string($path) || ! preg_match(self::PATTERN, $path, $matches)) {
            return null;
        }

        [, $uuid, $mainWidth] = $matches;
        $disk = Storage::disk(self::DISK);

        $sources = collect(self::WIDTHS)
            ->filter(fn (int $width): bool => $width < (int) $mainWidth)
            ->map(fn (int $width): string => $disk->url(self::DIRECTORY."/{$uuid}-{$width}.webp")." {$width}w")
            ->push($disk->url($path)." {$mainWidth}w");

        return new ResponsiveImage(
            src: $disk->url($path),
            srcset: $sources->implode(', '),
            alt: Value::string($value['alt'] ?? null),
            position: (FocalPoint::tryFrom(Value::string($value['focus'] ?? null)) ?? FocalPoint::Center)->position(),
        );
    }

    /**
     * URL da menor versão gerada (miniaturas do painel), ou null sem foto.
     */
    public static function smallestUrl(mixed $value): ?string
    {
        $path = self::firstFile(is_array($value) ? ($value['path'] ?? null) : null);

        if (! is_string($path) || ! preg_match(self::PATTERN, $path, $matches)) {
            return null;
        }

        [, $uuid, $mainWidth] = $matches;
        $smallest = min(self::WIDTHS[0], (int) $mainWidth);

        return Storage::disk(self::DISK)->url($smallest < (int) $mainWidth ? self::DIRECTORY."/{$uuid}-{$smallest}.webp" : $path);
    }

    private function convert(string $source, int $width): string
    {
        $target = sys_get_temp_dir().'/'.Str::uuid().'.webp';

        Image::load($source)
            ->fit(Fit::Max, $width, $width * 2)
            ->format('webp')
            ->quality(80)
            ->save($target);

        return $target;
    }

    /**
     * O FileUpload guarda o caminho como string ou como lista de um item.
     */
    private static function firstFile(mixed $value): mixed
    {
        return is_array($value) ? (array_values($value)[0] ?? null) : $value;
    }
}
