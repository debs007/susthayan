<?php

namespace App\Jobs;

use App\Models\CatalogueUpload;
use App\Services\Catalog\CatalogueSheetImporter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Applies an uploaded catalogue sheet in the background - see
 * CatalogueSheetImporter. Same queue settings as the product import: a
 * sheet can hold most of the catalogue, so it can take a while, and a
 * half-applied sheet isn't safe to retry blindly.
 */
class ProcessCatalogueUploadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 14400;

    public int $tries = 1;

    public function __construct(public readonly CatalogueUpload $upload) {}

    public function handle(CatalogueSheetImporter $importer): void
    {
        $importer->run($this->upload->fresh());
    }

    public function failed(?Throwable $e): void
    {
        $this->upload->fresh()?->update([
            'status' => 'failed',
            'error_message' => 'The upload stopped before finishing'.($e ? ': '.$e->getMessage() : '.').' Rows processed before that were saved.',
            'finished_at' => now(),
        ]);
    }
}
