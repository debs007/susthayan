<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/** A downloaded catalogue CSV - see the catalogue_sheets migration. */
class CatalogueSheet extends Model
{
    public const TYPE_PRODUCTS = 'products';
    public const TYPE_STOCK = 'stock';

    protected $fillable = ['ref', 'type', 'row_count', 'ids_path', 'filters', 'created_by'];

    protected $casts = [
        'filters' => 'array',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function uploads(): HasMany
    {
        return $this->hasMany(CatalogueUpload::class);
    }

    /**
     * The row ids this sheet was downloaded with (product ids, or head
     * office inventory ids for a stock sheet), streamed from its file.
     *
     * @return \Generator<int, int>
     */
    public function exportedIds(): \Generator
    {
        $path = Storage::disk('local')->path($this->ids_path);
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return;
        }

        try {
            while (($line = fgets($handle)) !== false) {
                $id = (int) trim($line);
                if ($id > 0) {
                    yield $id;
                }
            }
        } finally {
            fclose($handle);
        }
    }

    public function label(): string
    {
        return $this->type === self::TYPE_STOCK ? 'Head office stock sheet' : 'Product sheet';
    }
}
