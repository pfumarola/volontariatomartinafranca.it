<?php

namespace App\Models\Concerns;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

/**
 * Cancella dal disco i file caricati quando vengono sostituiti o quando
 * il record viene eliminato, per non lasciare file orfani.
 *
 * Il modello dichiara gli attributi con `uploadedFileAttributes()`;
 * ogni attributo può contenere un percorso o un array di percorsi.
 */
trait HasUploadedFiles
{
    public static function bootHasUploadedFiles(): void
    {
        static::updated(function ($model): void {
            foreach ($model->uploadedFileAttributes() as $attribute) {
                if (! $model->wasChanged($attribute)) {
                    continue;
                }

                $before = static::filePaths($model->getRawOriginal($attribute));
                $after = static::filePaths($model->getAttributes()[$attribute] ?? null);

                static::deleteUploadedFiles(array_diff($before, $after));
            }
        });

        static::deleted(function ($model): void {
            foreach ($model->uploadedFileAttributes() as $attribute) {
                static::deleteUploadedFiles(static::filePaths($model->getAttributes()[$attribute] ?? null));
            }
        });
    }

    /**
     * @return list<string>
     */
    abstract public function uploadedFileAttributes(): array;

    public static function uploadsDisk(): string
    {
        return 'public';
    }

    /**
     * @return list<string>
     */
    protected static function filePaths(mixed $value): array
    {
        if (is_string($value) && str_starts_with(trim($value), '[')) {
            $value = json_decode($value, true);
        }

        return array_values(array_filter(Arr::wrap($value), fn ($path): bool => is_string($path) && $path !== ''));
    }

    /**
     * @param  array<string>  $paths
     */
    protected static function deleteUploadedFiles(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(static::uploadsDisk())->delete(array_values($paths));
        }
    }
}
