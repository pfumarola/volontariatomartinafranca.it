<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAssociation;
use App\Models\Concerns\HasUploadedFiles;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

/**
 * Documento scaricabile (statuto, bilancio, moduli...) di un'associazione.
 */
class Document extends Model
{
    use BelongsToAssociation;

    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    use HasUploadedFiles;

    protected $fillable = [
        'association_id',
        'title',
        'description',
        'file',
        'original_name',
        'document_date',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
            'size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Dimensione e tipo si leggono dal file, non dal modulo.
        static::saving(function (Document $document): void {
            if (! $document->isDirty('file') || blank($document->file)) {
                return;
            }

            $disk = Storage::disk(static::uploadsDisk());

            if ($disk->exists($document->file)) {
                $document->size = $disk->size($document->file);
                $document->mime_type = $disk->mimeType($document->file) ?: null;
            }
        });
    }

    public function uploadedFileAttributes(): array
    {
        return ['file'];
    }

    public function url(): string
    {
        return Storage::disk(static::uploadsDisk())->url($this->file);
    }

    public function humanSize(): ?string
    {
        return $this->size ? Number::fileSize($this->size, maxPrecision: 1) : null;
    }

    public function extension(): string
    {
        return strtoupper(pathinfo($this->original_name ?: $this->file, PATHINFO_EXTENSION));
    }

    /**
     * @param  Builder<Document>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_published'), true);
    }

    /**
     * @param  Builder<Document>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderByDesc('document_date')->orderBy('title');
    }
}
