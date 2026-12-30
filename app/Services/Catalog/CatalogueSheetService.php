<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\CatalogueSheet;
use App\Models\Category;
use App\Models\Franchise;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads selected products as an editable CSV - either the product
 * details and price ("product sheet") or the head office's batches of
 * those products ("stock sheet"). CatalogueSheetImporter reads the same
 * columns back.
 *
 * Every row carries the sheet's reference in the last column, so an
 * upload knows which download it came from - that's what lets "remove
 * the rows I deleted" work without guessing.
 */
class CatalogueSheetService
{
    /** key => column heading, in sheet order. */
    public const PRODUCT_COLUMNS = [
        'id' => 'ID',
        'name' => 'Name',
        'brand' => 'Brand',
        'manufacturer' => 'Manufacturer',
        'category' => 'Category',
        'salt_composition' => 'Salt composition',
        'unit' => 'Pack / unit',
        'hsn_code' => 'HSN code',
        'barcode' => 'Barcode',
        'drug_schedule' => 'Drug schedule',
        'prescription_required' => 'Prescription required',
        'mrp' => 'MRP',
        'selling_price' => 'Selling price',
        'tax_percentage' => 'GST %',
        'is_active' => 'Active',
        'description' => 'Description',
        'sheet' => 'Sheet',
    ];

    public const STOCK_COLUMNS = [
        'stock_id' => 'Stock ID',
        'product_id' => 'Product ID',
        'product' => 'Product',
        'batch_no' => 'Batch no',
        'expiry_date' => 'Expiry date',
        'quantity' => 'Quantity',
        'reserved' => 'Reserved for orders',
        'purchase_rate' => 'Purchase rate',
        'sheet' => 'Sheet',
    ];

    /** "Selling price" / "selling_price" / " SELLING PRICE " all match. */
    public static function headerKey(string $heading): string
    {
        $heading = preg_replace('/^\xEF\xBB\xBF/', '', $heading);

        return trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($heading))), '_');
    }

    /**
     * Column position for every known key the header has.
     *
     * @param  array<int, string|null>  $header
     * @return array{0: ?string, 1: array<string, int>} the sheet type (null = not a catalogue sheet) and key => index
     */
    public static function mapHeader(array $header): array
    {
        $normalized = array_map(fn ($h) => self::headerKey((string) $h), $header);

        foreach ([CatalogueSheet::TYPE_STOCK => self::STOCK_COLUMNS, CatalogueSheet::TYPE_PRODUCTS => self::PRODUCT_COLUMNS] as $type => $columns) {
            $map = [];
            foreach ($columns as $key => $label) {
                $index = array_search(self::headerKey($label), $normalized, true);
                if ($index === false) {
                    $index = array_search($key, $normalized, true);
                }
                if ($index !== false) {
                    $map[$key] = $index;
                }
            }

            $required = $type === CatalogueSheet::TYPE_STOCK ? ['stock_id', 'product_id', 'batch_no'] : ['id', 'name'];

            if (count(array_intersect_key($map, array_flip($required))) === count($required)) {
                return [$type, $map];
            }
        }

        return [null, []];
    }

    /**
     * @param  Builder<Product>  $products  the selection (filters, or picked ids)
     */
    public function exportProducts(Builder $products, User $by, array $filters): StreamedResponse
    {
        $sheet = $this->newSheet(CatalogueSheet::TYPE_PRODUCTS, $by, $filters);
        $filename = 'products-'.$sheet->ref.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($products, $sheet) {
            $out = fopen('php://output', 'w');
            $ids = fopen(Storage::disk('local')->path($sheet->ids_path), 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel: show ₹ and non-English text correctly
            fputcsv($out, array_values(self::PRODUCT_COLUMNS), escape: '');

            $brands = Brand::pluck('name', 'id');
            $categories = Category::pluck('name', 'id');
            $count = 0;

            (clone $products)
                ->with(['prices' => fn ($q) => $q->whereNull('franchise_id')])
                ->lazyById(1000)
                ->each(function (Product $product) use ($out, $ids, $brands, $categories, $sheet, &$count) {
                    $price = $product->prices->first();

                    fputcsv($out, [
                        $product->id,
                        $product->name,
                        $brands[$product->brand_id] ?? '',
                        $product->manufacturer,
                        $categories[$product->category_id] ?? '',
                        $product->salt_composition,
                        $product->unit,
                        $product->hsn_code,
                        $product->barcode,
                        strtoupper($product->drug_schedule ?? 'otc'),
                        $product->prescription_required ? 'Yes' : 'No',
                        $price?->mrp,
                        $price?->selling_price,
                        $price ? rtrim(rtrim((string) $price->tax_percentage, '0'), '.') : '',
                        $product->is_active ? 'Yes' : 'No',
                        $product->description,
                        $sheet->ref,
                    ], escape: '');
                    fwrite($ids, $product->id."\n");
                    $count++;
                });

            fclose($ids);
            fclose($out);
            $sheet->update(['row_count' => $count]);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * The head office's batches of the selected products. Selected products
     * with no head office stock get one empty row each - fill in batch,
     * expiry and quantity to add stock for them.
     *
     * @param  Builder<Product>  $products
     */
    public function exportStock(Builder $products, User $by, array $filters): StreamedResponse
    {
        $sheet = $this->newSheet(CatalogueSheet::TYPE_STOCK, $by, $filters);
        $headOfficeId = Franchise::headOfficeId();
        $filename = 'head-office-stock-'.$sheet->ref.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($products, $sheet, $headOfficeId) {
            $out = fopen('php://output', 'w');
            $ids = fopen(Storage::disk('local')->path($sheet->ids_path), 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_values(self::STOCK_COLUMNS), escape: '');
            $count = 0;

            (clone $products)
                ->select(['id', 'name'])
                ->with(['inventory' => fn ($q) => $q->where('franchise_id', $headOfficeId)->orderBy('expiry_date')])
                ->lazyById(1000)
                ->each(function (Product $product) use ($out, $ids, $sheet, &$count) {
                    if ($product->inventory->isEmpty()) {
                        fputcsv($out, ['', $product->id, $product->name, '', '', '', '', '', $sheet->ref], escape: '');

                        return;
                    }

                    foreach ($product->inventory as $batch) {
                        fputcsv($out, [
                            $batch->id,
                            $product->id,
                            $product->name,
                            $batch->batch_no,
                            $batch->expiry_date?->format('Y-m-d'),
                            $batch->quantity,
                            $batch->reserved_quantity,
                            $batch->purchase_rate,
                            $sheet->ref,
                        ], escape: '');
                        fwrite($ids, $batch->id."\n");
                        $count++;
                    }
                });

            fclose($ids);
            fclose($out);
            $sheet->update(['row_count' => $count]);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function newSheet(string $type, User $by, array $filters): CatalogueSheet
    {
        do {
            $ref = ($type === CatalogueSheet::TYPE_STOCK ? 'SS-' : 'PS-').strtoupper(Str::random(8));
        } while (CatalogueSheet::where('ref', $ref)->exists());

        $path = 'catalogue-sheets/'.$ref.'.ids';
        Storage::disk('local')->put($path, '');

        return CatalogueSheet::create([
            'ref' => $ref,
            'type' => $type,
            'ids_path' => $path,
            'filters' => $filters,
            'created_by' => $by->id,
        ]);
    }
}
