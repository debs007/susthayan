<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\CartItem;
use App\Models\CatalogueSheet;
use App\Models\CatalogueUpload;
use App\Models\Category;
use App\Models\Franchise;
use App\Models\Inventory;
use App\Models\OrderItemBatch;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Applies an uploaded catalogue CSV (see CatalogueSheetService for the
 * columns). Three modes:
 *
 *  - upsert: rows with an ID update that product / batch, rows without
 *            one are added.
 *  - add:    only rows without an ID are added; existing rows are left
 *            exactly as they are, whatever the sheet says.
 *  - sync:   upsert, plus every row that was in the downloaded sheet but
 *            isn't in the upload is removed. Needs the sheet's reference
 *            (the "Sheet" column) to know what was downloaded.
 *
 * Rules worth knowing:
 *  - A product's name is never changed by an upload (only new rows use it).
 *  - Only the columns present in the file are touched - delete a column
 *    and that field is left alone.
 *  - A row is all-or-nothing: any problem skips the whole row and it's
 *    listed with its line number.
 *  - "Removed" products are taken off the storefront (restorable from the
 *    catalogue), and only permanently deleted when asked AND they have no
 *    order or purchase history - same rule as the Delete button.
 *  - A removed stock batch is deleted, unless stock in it is reserved for
 *    orders or it's already in an order's history - then only the
 *    unreserved quantity is cleared.
 */
class CatalogueSheetImporter
{
    private const CHUNK = 500;
    private const MAX_LOGGED_ERRORS = 500;

    private CatalogueUpload $upload;
    private ?User $uploader = null;

    /** @var array<string, int> column key => index */
    private array $map = [];

    /** @var array<int, true> ids present in the upload (exported rows only) */
    private array $seen = [];

    private array $errors = [];
    private array $counts = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'removed' => 0, 'skipped' => 0];

    /** @var array<string, int> lowercased brand name => id */
    private array $brands = [];

    /** @var array<string, int> lowercased category name => id */
    private array $categories = [];

    private int $headOfficeId = 0;

    public function run(CatalogueUpload $upload): void
    {
        $this->upload = $upload;
        $this->uploader = $upload->uploader;
        @ini_set('memory_limit', '1024M');

        $path = Storage::disk('local')->path($upload->stored_path);

        try {
            $upload->update(['status' => 'processing', 'started_at' => now()]);

            [$type, $this->map, $total, $refs] = $this->scan($path);

            if ($type === null) {
                throw new RuntimeException("This file doesn't look like a product or stock sheet - the first row must be the column headings from a downloaded sheet.");
            }

            if ($type !== $upload->type) {
                throw new RuntimeException('This is a '.($type === CatalogueSheet::TYPE_STOCK ? 'stock' : 'product').' sheet, but it was uploaded as a '.($upload->type === CatalogueSheet::TYPE_STOCK ? 'stock' : 'product').' sheet.');
            }

            $sheet = $this->resolveSheet($refs, $type);
            $upload->update(['total_rows' => $total, 'catalogue_sheet_id' => $sheet?->id]);

            if ($type === CatalogueSheet::TYPE_STOCK) {
                $this->headOfficeId = Franchise::headOfficeId();
            } else {
                $this->brands = Brand::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim($name)) => $id])->all();
                $this->categories = Category::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim($name)) => $id])->all();
            }

            $this->eachChunk($path, function (array $rows) use ($type) {
                DB::transaction(fn () => $type === CatalogueSheet::TYPE_STOCK ? $this->stockChunk($rows) : $this->productChunk($rows));
                $this->saveProgress(count($rows));
            });

            if ($upload->mode === CatalogueUpload::MODE_SYNC && $sheet) {
                $type === CatalogueSheet::TYPE_STOCK ? $this->removeStock($sheet) : $this->removeProducts($sheet);
            }

            $this->saveProgress(0, [
                'status' => 'completed',
                'finished_at' => now(),
            ]);

            activity('catalogue-sheet')
                ->causedBy($this->uploader)
                ->performedOn($upload)
                ->withProperties(['mode' => $upload->mode, 'sheet' => $sheet?->ref] + $this->counts)
                ->log(($type === CatalogueSheet::TYPE_STOCK ? 'Head office stock' : 'Product').' sheet uploaded');
        } catch (Throwable $e) {
            $this->saveProgress(0, [
                'status' => 'failed',
                'error_message' => $e instanceof RuntimeException ? $e->getMessage() : 'The upload stopped unexpectedly: '.$e->getMessage(),
                'finished_at' => now(),
            ]);

            if (! $e instanceof RuntimeException) {
                report($e);
            }
        }
    }

    /**
     * First pass: what kind of sheet, how many rows, which sheet refs.
     *
     * @return array{0: ?string, 1: array<string, int>, 2: int, 3: array<string, true>}
     */
    private function scan(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('The uploaded file could not be read.');
        }

        try {
            $header = fgetcsv($handle, escape: '');

            if (! $header) {
                return [null, [], 0, []];
            }

            [$type, $map] = CatalogueSheetService::mapHeader($header);
            $total = 0;
            $refs = [];

            while (($row = fgetcsv($handle, escape: '')) !== false) {
                if ($this->isBlankRow($row)) {
                    continue;
                }

                $total++;

                if (isset($map['sheet']) && ($ref = strtoupper(trim((string) ($row[$map['sheet']] ?? '')))) !== '') {
                    $refs[$ref] = true;
                }
            }

            return [$type, $map, $total, $refs];
        } finally {
            fclose($handle);
        }
    }

    /** @param  array<string, true>  $refs */
    private function resolveSheet(array $refs, string $type): ?CatalogueSheet
    {
        $mode = $this->upload->mode;

        if (count($refs) > 1) {
            if ($mode === CatalogueUpload::MODE_SYNC) {
                throw new RuntimeException('This file mixes rows from '.count($refs).' different downloads ('.implode(', ', array_slice(array_keys($refs), 0, 4)).'). To remove deleted rows, upload one downloaded sheet at a time.');
            }

            return null;
        }

        $ref = array_key_first($refs);

        // Every row was deleted (or the column was): the downloaded file's
        // name still carries the reference, e.g. products-PS-7KQ2M9XA-....csv
        if (! $ref && preg_match('/\b((?:PS|SS)-[A-Z0-9]{8})\b/i', $this->upload->original_filename, $m)) {
            $ref = strtoupper($m[1]);
        }

        $sheet = $ref ? CatalogueSheet::where('ref', $ref)->first() : null;

        if ($mode !== CatalogueUpload::MODE_SYNC) {
            return $sheet && $sheet->type === $type ? $sheet : null;
        }

        if (! $ref) {
            throw new RuntimeException('To remove the rows you deleted, the file needs its "Sheet" column (it says which download it came from). Download the sheet again, edit it, and upload it without removing that column.');
        }

        if (! $sheet || $sheet->type !== $type) {
            throw new RuntimeException("Sheet {$ref} isn't a ".($type === CatalogueSheet::TYPE_STOCK ? 'stock' : 'product').' sheet downloaded from this catalogue.');
        }

        if (! Storage::disk('local')->exists($sheet->ids_path)) {
            throw new RuntimeException("The record of what sheet {$ref} contained is missing, so deleted rows can't be worked out. Download a fresh sheet.");
        }

        return $sheet;
    }

    private function eachChunk(string $path, callable $callback): void
    {
        $handle = fopen($path, 'r');
        fgetcsv($handle, escape: ''); // header
        $line = 1;
        $rows = [];

        while (($row = fgetcsv($handle, escape: '')) !== false) {
            $line++;

            if ($this->isBlankRow($row)) {
                continue;
            }

            $rows[$line] = $row;

            if (count($rows) >= self::CHUNK) {
                $callback($rows);
                $rows = [];
            }
        }

        if ($rows) {
            $callback($rows);
        }

        fclose($handle);
    }

    // ------------------------------------------------------------------
    // Product sheet
    // ------------------------------------------------------------------

    /** @param  array<int, array<int, string|null>>  $rows  line number => cells */
    private function productChunk(array $rows): void
    {
        $ids = [];
        $newNames = [];

        foreach ($rows as $row) {
            $id = $this->cell($row, 'id');
            if ($id !== '' && ctype_digit($id)) {
                $ids[] = (int) $id;
            } elseif ($id === '' && ($name = $this->cell($row, 'name')) !== '') {
                $newNames[] = $name;
            }
        }

        $products = $ids ? Product::whereIn('id', $ids)->get()->keyBy('id') : collect();
        $prices = $ids ? ProductPrice::whereIn('product_id', $ids)->whereNull('franchise_id')->get()->keyBy('product_id') : collect();
        $existingNames = $newNames
            ? Product::whereIn('name', array_unique($newNames))->pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [mb_strtolower($name) => $id])->all()
            : [];

        foreach ($rows as $line => $row) {
            $id = $this->cell($row, 'id');

            try {
                if ($id === '') {
                    $this->createProduct($row, $existingNames);
                    continue;
                }

                if (! ctype_digit($id)) {
                    throw new RuntimeException("ID \"{$id}\" isn't a product ID - leave it empty for a new product.");
                }

                $this->seen[(int) $id] = true;

                if ($this->upload->mode === CatalogueUpload::MODE_ADD) {
                    $this->counts['unchanged']++;
                    continue;
                }

                $product = $products->get((int) $id);

                if (! $product) {
                    throw new RuntimeException("Product ID {$id} doesn't exist (it may have been deleted).");
                }

                $this->updateProduct($product, $prices->get($product->id), $row);
            } catch (RuntimeException $e) {
                $this->rowError($line, $id, $e->getMessage());
            }
        }
    }

    private function updateProduct(Product $product, ?ProductPrice $price, array $row): void
    {
        $attributes = $this->productAttributes($row, $product);
        $newPrice = $this->priceValues($row, $price);

        $product->fill($attributes);
        $productChanged = $product->isDirty();

        $priceChanged = $newPrice !== null && (
            ! $price
            || (float) $price->mrp !== $newPrice['mrp']
            || (float) $price->selling_price !== $newPrice['selling_price']
            || (float) $price->tax_percentage !== $newPrice['tax_percentage']
        );

        if (! $productChanged && ! $priceChanged) {
            $this->counts['unchanged']++;

            return;
        }

        if ($productChanged) {
            $product->save();
        }

        if ($priceChanged) {
            ProductPrice::updateOrCreate(
                ['product_id' => $product->id, 'franchise_id' => null],
                $newPrice + ['effective_from' => $price?->effective_from ?? today()],
            );
        }

        $this->counts['updated']++;
    }

    /** @param  array<string, int>  $existingNames  lowercased name => id, for this chunk */
    private function createProduct(array $row, array &$existingNames): void
    {
        $name = $this->cell($row, 'name');

        if ($name === '') {
            throw new RuntimeException('A new product (no ID) needs a name.');
        }

        if (mb_strlen($name) > 255) {
            throw new RuntimeException('The name is longer than 255 characters.');
        }

        if (isset($existingNames[mb_strtolower($name)])) {
            throw new RuntimeException("\"{$name}\" already exists as product ID {$existingNames[mb_strtolower($name)]} - put that ID in the ID column to update it.");
        }

        $attributes = $this->productAttributes($row, null);
        $price = $this->priceValues($row, null);

        $product = Product::create($attributes + [
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
            'is_active' => $attributes['is_active'] ?? true,
            'drug_schedule' => $attributes['drug_schedule'] ?? 'otc',
            'prescription_required' => $attributes['prescription_required'] ?? false,
        ]);

        if ($price !== null) {
            ProductPrice::create($price + ['product_id' => $product->id, 'franchise_id' => null, 'effective_from' => today()]);
        }

        $existingNames[mb_strtolower($name)] = $product->id;
        $this->counts['created']++;
    }

    /** Attribute changes from whichever columns the file has. */
    private function productAttributes(array $row, ?Product $product): array
    {
        $attributes = [];

        if ($this->has('brand')) {
            $brand = $this->cell($row, 'brand');
            $attributes['brand_id'] = $brand === '' ? null : $this->brandId($brand);
        }

        if ($this->has('category')) {
            $category = $this->cell($row, 'category');

            if ($category === '') {
                $attributes['category_id'] = null;
            } elseif (isset($this->categories[mb_strtolower($category)])) {
                $attributes['category_id'] = $this->categories[mb_strtolower($category)];
            } else {
                throw new RuntimeException("Category \"{$category}\" doesn't exist - add it under Manage categories first, or fix the spelling.");
            }
        }

        foreach (['manufacturer' => 255, 'salt_composition' => 255, 'unit' => 255, 'hsn_code' => 20] as $key => $max) {
            if ($this->has($key)) {
                $value = $this->cell($row, $key);
                if (mb_strlen($value) > $max) {
                    throw new RuntimeException(self::label($key)." is longer than {$max} characters.");
                }
                $attributes[$key] = $value === '' ? null : $value;
            }
        }

        if ($this->has('description')) {
            $value = $this->cell($row, 'description');
            $attributes['description'] = $value === '' ? null : $value;
        }

        if ($this->has('barcode')) {
            $barcode = $this->cell($row, 'barcode');

            if ($barcode === '') {
                $attributes['barcode'] = null;
            } else {
                if (mb_strlen($barcode) > 255) {
                    throw new RuntimeException('The barcode is too long.');
                }

                if ($barcode !== $product?->barcode) {
                    $owner = Product::where('barcode', $barcode)->when($product, fn ($q) => $q->whereKeyNot($product->id))->value('id');
                    if ($owner) {
                        throw new RuntimeException("Barcode {$barcode} already belongs to product ID {$owner}.");
                    }
                }

                $attributes['barcode'] = $barcode;
            }
        }

        if ($this->has('drug_schedule') && ($schedule = $this->cell($row, 'drug_schedule')) !== '') {
            $normalized = strtolower(preg_replace('/^schedule\s*/i', '', $schedule));
            if (! in_array($normalized, ['otc', 'h', 'h1', 'x'], true)) {
                throw new RuntimeException("Drug schedule \"{$schedule}\" should be OTC, H, H1 or X.");
            }
            $attributes['drug_schedule'] = $normalized;
        }

        foreach (['prescription_required', 'is_active'] as $key) {
            if ($this->has($key) && ($value = $this->cell($row, $key)) !== '') {
                $attributes[$key] = $this->bool($value, self::label($key));
            }
        }

        return $attributes;
    }

    /**
     * The default (all-store) price from the MRP / Selling price / GST
     * columns, or null when the row doesn't set one. Blank cells keep the
     * current value.
     *
     * @return array{mrp: float, selling_price: float, tax_percentage: float}|null
     */
    private function priceValues(array $row, ?ProductPrice $current): ?array
    {
        $cells = [];
        foreach (['mrp', 'selling_price', 'tax_percentage'] as $key) {
            $cells[$key] = $this->has($key) ? $this->cell($row, $key) : '';
        }

        if ($cells['mrp'] === '' && $cells['selling_price'] === '' && $cells['tax_percentage'] === '') {
            return null;
        }

        $selling = $cells['selling_price'] !== '' ? $this->money($cells['selling_price'], 'Selling price') : ($current ? (float) $current->selling_price : null);

        if ($selling === null) {
            throw new RuntimeException('A price needs the selling price.');
        }

        $mrp = $cells['mrp'] !== '' ? $this->money($cells['mrp'], 'MRP') : ($current ? (float) $current->mrp : $selling);
        $tax = $cells['tax_percentage'] !== '' ? $this->money(rtrim($cells['tax_percentage'], '%'), 'GST %') : ($current ? (float) $current->tax_percentage : 0.0);

        if ($selling > $mrp) {
            throw new RuntimeException("Selling price ₹{$selling} is above the MRP ₹{$mrp}.");
        }

        if ($tax > 100) {
            throw new RuntimeException("GST {$tax}% isn't a valid rate.");
        }

        return ['mrp' => $mrp, 'selling_price' => $selling, 'tax_percentage' => $tax];
    }

    private function brandId(string $name): int
    {
        $key = mb_strtolower($name);

        if (! isset($this->brands[$key])) {
            if (mb_strlen($name) > 255) {
                throw new RuntimeException('The brand name is too long.');
            }

            $slug = Str::slug($name) ?: 'brand';
            $base = $slug;
            $n = 1;
            while (Brand::where('slug', $slug)->exists()) {
                $slug = $base.'-'.++$n;
            }

            $this->brands[$key] = Brand::create(['name' => $name, 'slug' => $slug, 'is_active' => true])->id;
        }

        return $this->brands[$key];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;

        while (Product::where('slug', $slug)->exists()) {
            $slug = $base.'-'.strtolower(Str::random(5));
        }

        return $slug;
    }

    private function removeProducts(CatalogueSheet $sheet): void
    {
        $this->inBatches($sheet, function (array $ids) {
            if ($this->upload->purge_removed) {
                $deletable = Product::whereIn('id', $ids)
                    ->whereDoesntHave('orderItems')
                    ->whereDoesntHave('purchaseOrderItems')
                    ->whereDoesntHave('goodsReceiptItems')
                    ->pluck('id')
                    ->all();

                if ($deletable) {
                    CartItem::whereIn('product_id', $deletable)->delete();
                    Inventory::whereIn('product_id', $deletable)->delete();
                    $this->counts['removed'] += Product::whereIn('id', $deletable)->delete();
                    $ids = array_values(array_diff($ids, $deletable));
                }
            }

            if ($ids) {
                $this->counts['removed'] += Product::whereIn('id', $ids)->where('is_active', true)->update(['is_active' => false, 'updated_at' => now()]);
            }
        });
    }

    // ------------------------------------------------------------------
    // Head office stock sheet
    // ------------------------------------------------------------------

    private function stockChunk(array $rows): void
    {
        $stockIds = [];
        $productIds = [];

        foreach ($rows as $row) {
            if (ctype_digit($id = $this->cell($row, 'stock_id'))) {
                $stockIds[] = (int) $id;
            }
            if (ctype_digit($pid = $this->cell($row, 'product_id'))) {
                $productIds[] = (int) $pid;
            }
        }

        $batches = $stockIds ? Inventory::whereIn('id', $stockIds)->where('franchise_id', $this->headOfficeId)->get()->keyBy('id') : collect();
        $knownProducts = $productIds ? Product::whereIn('id', array_unique($productIds))->pluck('id')->flip()->all() : [];

        foreach ($rows as $line => $row) {
            $id = $this->cell($row, 'stock_id');

            try {
                if ($id === '') {
                    $this->createBatch($row, $knownProducts);
                    continue;
                }

                if (! ctype_digit($id)) {
                    throw new RuntimeException("Stock ID \"{$id}\" isn't valid - leave it empty for a new batch.");
                }

                $this->seen[(int) $id] = true;

                if ($this->upload->mode === CatalogueUpload::MODE_ADD) {
                    $this->counts['unchanged']++;
                    continue;
                }

                $batch = $batches->get((int) $id);

                if (! $batch) {
                    throw new RuntimeException("Stock ID {$id} isn't a head office batch (it may have been removed).");
                }

                $this->updateBatch($batch, $row);
            } catch (RuntimeException $e) {
                $this->rowError($line, $id, $e->getMessage());
            }
        }
    }

    private function updateBatch(Inventory $batch, array $row): void
    {
        $productId = $this->cell($row, 'product_id');
        if ($productId !== '' && (int) $productId !== (int) $batch->product_id) {
            throw new RuntimeException("A batch can't be moved to another product (it belongs to product ID {$batch->product_id}). Add a new row instead.");
        }

        $values = $this->batchValues($row, $batch);
        $before = $batch->only(['batch_no', 'expiry_date', 'quantity', 'purchase_rate']);
        $batch->fill($values);

        if (! $batch->isDirty()) {
            $this->counts['unchanged']++;

            return;
        }

        if ($batch->isDirty('batch_no')
            && Inventory::where('franchise_id', $this->headOfficeId)->where('product_id', $batch->product_id)->where('batch_no', $batch->batch_no)->whereKeyNot($batch->id)->exists()) {
            throw new RuntimeException("Batch {$batch->batch_no} already exists for this product - edit that row instead.");
        }

        $batch->save();
        $this->logStock($batch, 'updated', $before);
        $this->counts['updated']++;
    }

    /** @param  array<int, int>  $knownProducts  product id => index */
    private function createBatch(array $row, array $knownProducts): void
    {
        $productId = $this->cell($row, 'product_id');
        $batchNo = $this->cell($row, 'batch_no');

        // An untouched placeholder row for a product with no stock.
        if ($batchNo === '' && $this->cell($row, 'quantity') === '' && $this->cell($row, 'expiry_date') === '') {
            return;
        }

        if (! ctype_digit($productId) || ! isset($knownProducts[(int) $productId])) {
            throw new RuntimeException($productId === '' ? 'A new batch needs the Product ID.' : "Product ID {$productId} doesn't exist.");
        }

        if ($batchNo === '') {
            throw new RuntimeException('A new batch needs a batch number.');
        }

        $existing = Inventory::where('franchise_id', $this->headOfficeId)->where('product_id', (int) $productId)->where('batch_no', $batchNo)->first();

        if ($existing) {
            if ($this->upload->mode === CatalogueUpload::MODE_ADD) {
                throw new RuntimeException("Batch {$batchNo} already exists for product ID {$productId} (stock ID {$existing->id}) - left unchanged.");
            }

            $this->seen[$existing->id] = true;
            $this->updateBatch($existing, $row);

            return;
        }

        $values = $this->batchValues($row, null);

        if (! isset($values['expiry_date'])) {
            throw new RuntimeException('A new batch needs its expiry date.');
        }

        $batch = Inventory::create($values + [
            'franchise_id' => $this->headOfficeId,
            'product_id' => (int) $productId,
            'reserved_quantity' => 0,
            'quantity' => $values['quantity'] ?? 0,
        ]);

        $this->logStock($batch, 'added', []);
        $this->counts['created']++;
    }

    private function batchValues(array $row, ?Inventory $batch): array
    {
        $values = [];

        $batchNo = $this->cell($row, 'batch_no');
        if ($batchNo === '') {
            if ($batch) {
                throw new RuntimeException("The batch number can't be blank.");
            }
        } else {
            if (mb_strlen($batchNo) > 255) {
                throw new RuntimeException('The batch number is too long.');
            }
            $values['batch_no'] = $batchNo;
        }

        if ($this->has('expiry_date') && ($expiry = $this->cell($row, 'expiry_date')) !== '') {
            $values['expiry_date'] = $this->date($expiry);
        }

        if ($this->has('quantity') && ($quantity = $this->cell($row, 'quantity')) !== '') {
            if (! preg_match('/^\d+$/', str_replace(',', '', $quantity))) {
                throw new RuntimeException("Quantity \"{$quantity}\" should be a whole number, 0 or more.");
            }
            $quantity = (int) str_replace(',', '', $quantity);

            if ($batch && $quantity < $batch->reserved_quantity) {
                throw new RuntimeException("{$batch->reserved_quantity} of this batch is reserved for orders - quantity can't go below that.");
            }
            $values['quantity'] = $quantity;
        }

        if ($this->has('purchase_rate')) {
            $rate = $this->cell($row, 'purchase_rate');
            $values['purchase_rate'] = $rate === '' ? null : $this->money($rate, 'Purchase rate');
        }

        return $values;
    }

    private function removeStock(CatalogueSheet $sheet): void
    {
        $this->inBatches($sheet, function (array $ids) {
            $batches = Inventory::whereIn('id', $ids)->where('franchise_id', $this->headOfficeId)->get();
            $inHistory = OrderItemBatch::whereIn('inventory_id', $batches->pluck('id'))->distinct()->pluck('inventory_id')->flip();

            foreach ($batches as $batch) {
                $before = $batch->only(['batch_no', 'expiry_date', 'quantity', 'purchase_rate']);

                if ($batch->reserved_quantity > 0 || isset($inHistory[$batch->id])) {
                    if ($batch->quantity > $batch->reserved_quantity) {
                        $batch->update(['quantity' => $batch->reserved_quantity]);
                        $this->logStock($batch, 'cleared (kept what is reserved or in order history)', $before);
                        $this->counts['removed']++;
                    }

                    continue;
                }

                $batch->delete();
                $this->logStock($batch, 'removed', $before);
                $this->counts['removed']++;
            }
        });
    }

    private function logStock(Inventory $batch, string $what, array $before): void
    {
        activity('stock-sheet')
            ->causedBy($this->uploader)
            ->performedOn($batch)
            ->withProperties([
                'upload_id' => $this->upload->id,
                'product_id' => $batch->product_id,
                'old' => $before,
                'new' => $what === 'removed' ? [] : $batch->only(['batch_no', 'expiry_date', 'quantity', 'purchase_rate']),
            ])
            ->log("Head office batch {$batch->batch_no} {$what} by stock sheet upload");
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /** Exported ids that aren't in the upload, a thousand at a time. */
    private function inBatches(CatalogueSheet $sheet, callable $callback): void
    {
        $batch = [];

        foreach ($sheet->exportedIds() as $id) {
            if (isset($this->seen[$id])) {
                continue;
            }

            $batch[] = $id;

            if (count($batch) >= 1000) {
                DB::transaction(fn () => $callback($batch));
                $batch = [];
            }
        }

        if ($batch) {
            DB::transaction(fn () => $callback($batch));
        }
    }

    private function has(string $key): bool
    {
        return isset($this->map[$key]);
    }

    private function cell(array $row, string $key): string
    {
        if (! isset($this->map[$key])) {
            return '';
        }

        return trim((string) ($row[$this->map[$key]] ?? ''));
    }

    private function isBlankRow(array $row): bool
    {
        return count(array_filter($row, fn ($cell) => trim((string) $cell) !== '')) === 0;
    }

    private function money(string $value, string $label): float
    {
        $clean = str_replace(['₹', ',', ' ', 'Rs.', 'Rs', 'INR'], '', $value);

        if (! is_numeric($clean) || (float) $clean < 0) {
            throw new RuntimeException("{$label} \"{$value}\" isn't a valid amount.");
        }

        return round((float) $clean, 2);
    }

    private function bool(string $value, string $label): bool
    {
        return match (strtolower($value)) {
            'yes', 'y', 'true', '1', 'active' => true,
            'no', 'n', 'false', '0', 'inactive', 'removed' => false,
            default => throw new RuntimeException("{$label} should be Yes or No, not \"{$value}\"."),
        };
    }

    /** 2027-03-31, 31/03/2027, 31-03-2027, 31.03.2027, 03/2027 or Mar 2027 (end of that month). */
    private function date(string $value): string
    {
        $value = trim($value);

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y', 'd-m-y', 'j/n/Y', 'j-n-Y'] as $format) {
            if (($date = $this->parseDate($format, $value)) && $date->format($format) === $value) {
                return $date->toDateString();
            }
        }

        foreach (['m/Y', 'n/Y', 'm-Y', 'M Y', 'M-Y', 'F Y', 'M y', 'M-y'] as $format) {
            if (($date = $this->parseDate($format, $value)) && strtolower($date->format($format)) === strtolower($value)) {
                return $date->endOfMonth()->toDateString();
            }
        }

        throw new RuntimeException("Expiry date \"{$value}\" isn't a date - use YYYY-MM-DD, DD/MM/YYYY or MM/YYYY.");
    }

    private function parseDate(string $format, string $value): ?Carbon
    {
        try {
            return Carbon::createFromFormat('!'.$format, $value) ?: null;
        } catch (Throwable) {
            return null;
        }
    }

    private function rowError(int $line, string $id, string $message): void
    {
        $this->counts['skipped']++;

        if (count($this->errors) < self::MAX_LOGGED_ERRORS) {
            $this->errors[] = ['line' => $line, 'id' => $id, 'message' => $message];
        }
    }

    private function saveProgress(int $processed, array $extra = []): void
    {
        $this->upload->processed_rows += $processed;

        $this->upload->fill($extra + [
            'created_count' => $this->counts['created'],
            'updated_count' => $this->counts['updated'],
            'unchanged_count' => $this->counts['unchanged'],
            'removed_count' => $this->counts['removed'],
            'skipped_count' => $this->counts['skipped'],
            'row_errors' => $this->errors,
        ])->save();
    }

    private static function label(string $key): string
    {
        return CatalogueSheetService::PRODUCT_COLUMNS[$key] ?? CatalogueSheetService::STOCK_COLUMNS[$key] ?? $key;
    }
}
