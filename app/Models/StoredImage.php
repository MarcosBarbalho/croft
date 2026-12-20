<?php

namespace App\Models;

use Closure;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Imagem já processada, identificada pelo SHA-256 do arquivo enviado. Um mesmo
 * arquivo pode estar em vários lugares do site (páginas, posts): ao apagar arquivos
 * no futuro, conferir se nenhum outro conteúdo ainda usa o caminho.
 *
 * @property string $kind
 * @property string $hash
 * @property string $path
 */
#[Fillable(['kind', 'hash', 'path'])]
class StoredImage extends Model
{
    /**
     * Devolve o caminho de um envio idêntico já processado; se não houver (ou o
     * arquivo sumiu do disco), processa com $store e registra o resultado.
     *
     * @param  Closure(UploadedFile): string  $store
     */
    public static function reuseOrStore(string $kind, string $disk, UploadedFile $file, Closure $store): string
    {
        $hash = (string) hash_file('sha256', (string) $file->getRealPath());
        $existing = self::query()->where('kind', $kind)->where('hash', $hash)->first();

        if ($existing && Storage::disk($disk)->exists($existing->path)) {
            return $existing->path;
        }

        $path = $store($file);

        self::query()->updateOrCreate(['kind' => $kind, 'hash' => $hash], ['path' => $path]);

        return $path;
    }
}
