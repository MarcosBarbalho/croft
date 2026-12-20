<?php

namespace App\Support\Images;

use App\Models\StoredImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;

/**
 * Imagens inseridas no meio do texto: reduzidas a no máximo 1600 px (o dobro da
 * largura da coluna de leitura) e convertidas para WebP.
 */
class ContentImage
{
    public const string DISK = 'public';

    public const string DIRECTORY = 'content';

    private const int MAX_SIZE = 1600;

    /**
     * Um arquivo idêntico a outro já enviado reaproveita o WebP existente.
     */
    public function store(UploadedFile $file): string
    {
        return StoredImage::reuseOrStore(self::DIRECTORY, self::DISK, $file, $this->process(...));
    }

    private function process(UploadedFile $file): string
    {
        $temporaryPath = sys_get_temp_dir().'/'.Str::uuid().'.webp';

        Image::load($file->getRealPath())
            ->fit(Fit::Max, self::MAX_SIZE, self::MAX_SIZE)
            ->format('webp')
            ->quality(80)
            ->save($temporaryPath);

        $path = self::DIRECTORY.'/'.Str::uuid().'.webp';

        Storage::disk(self::DISK)->put($path, (string) file_get_contents($temporaryPath));
        @unlink($temporaryPath);

        return $path;
    }

    /**
     * URL pública de uma imagem salva por este serviço. Caminhos fora da pasta de
     * conteúdo (vindos de HTML adulterado) são ignorados.
     */
    public static function url(mixed $path): ?string
    {
        if (! is_string($path) || ! preg_match('#^'.self::DIRECTORY.'/[A-Za-z0-9-]+\.webp$#', $path)) {
            return null;
        }

        return Storage::disk(self::DISK)->url($path);
    }
}
