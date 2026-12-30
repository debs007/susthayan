<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An edited catalogue CSV uploaded back - see the catalogue_sheets migration. */
class CatalogueUpload extends Model
{
    public const MODE_UPSERT = 'upsert';
    public const MODE_ADD = 'add';
    public const MODE_SYNC = 'sync';

    public const MODES = [
        self::MODE_UPSERT => 'Update existing rows and add new ones',
        self::MODE_ADD => 'Add new rows only - leave existing ones alone',
        self::MODE_SYNC => 'Update, add, and remove the rows I deleted from the sheet',
    ];

    protected $fillable = [
        'catalogue_sheet_id', 'type', 'mode', 'purge_removed', 'original_filename', 'stored_path',
        'status', 'total_rows', 'processed_rows', 'created_count', 'updated_count', 'unchanged_count',
        'removed_count', 'skipped_count', 'row_errors', 'error_message', 'uploaded_by', 'started_at', 'finished_at',
    ];

    protected $casts = [
        'purge_removed' => 'boolean',
        'row_errors' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function sheet(): BelongsTo
    {
        return $this->belongsTo(CatalogueSheet::class, 'catalogue_sheet_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isFinished(): bool
    {
        return in_array($this->status, ['completed', 'failed'], true);
    }

    public function progressPercentage(): int
    {
        if ($this->status === 'completed') {
            return 100;
        }

        return $this->total_rows > 0 ? (int) min(99, floor($this->processed_rows / $this->total_rows * 100)) : 0;
    }

    public function toStatusArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'total_rows' => $this->total_rows,
            'processed_rows' => $this->processed_rows,
            'created' => $this->created_count,
            'updated' => $this->updated_count,
            'unchanged' => $this->unchanged_count,
            'removed' => $this->removed_count,
            'skipped' => $this->skipped_count,
            'progress' => $this->progressPercentage(),
            'error_message' => $this->error_message,
            'finished' => $this->isFinished(),
        ];
    }
}
