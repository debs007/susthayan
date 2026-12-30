<?php

namespace App\Support;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The Products & Pricing filters - shared by the list, "Delete matching",
 * and the sheet downloads, so all three always mean the same products.
 *
 *  q                  name or exact barcode
 *  brands[]           any of these brand ids ("none" = no brand)
 *  manufacturers[]    any of these manufacturers (exact)
 *  category_id        one category ("none" = uncategorised)
 *  status             active | removed
 *  rx                 yes | no
 */
class CatalogueFilters
{
    public const KEYS = ['q', 'brands', 'manufacturers', 'category_id', 'status', 'rx'];

    /** @return Builder<Product> */
    public static function query(Request $request): Builder
    {
        return self::apply(Product::query(), $request->only(self::KEYS));
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public static function apply(Builder $query, array $filters): Builder
    {
        $brands = self::list($filters['brands'] ?? []);
        $manufacturers = self::list($filters['manufacturers'] ?? []);

        return $query
            ->when(trim((string) ($filters['q'] ?? '')) !== '', function ($query) use ($filters) {
                $q = trim((string) $filters['q']);
                $query->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('barcode', $q));
            })
            ->when($brands !== [], function ($query) use ($brands) {
                $ids = array_values(array_filter($brands, 'ctype_digit'));
                $query->where(function ($w) use ($ids, $brands) {
                    $w->whereIn('brand_id', $ids ?: [0]);
                    if (in_array('none', $brands, true)) {
                        $w->orWhereNull('brand_id');
                    }
                });
            })
            ->when($manufacturers !== [], fn ($query) => $query->whereIn('manufacturer', $manufacturers))
            ->when(($filters['category_id'] ?? '') !== '' && ($filters['category_id'] ?? null) !== null, function ($query) use ($filters) {
                $filters['category_id'] === 'none'
                    ? $query->whereNull('category_id')
                    : $query->where('category_id', (int) $filters['category_id']);
            })
            ->when(($filters['status'] ?? '') === 'active', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? '') === 'removed', fn ($query) => $query->where('is_active', false))
            ->when(($filters['rx'] ?? '') === 'yes', fn ($query) => $query->where('prescription_required', true))
            ->when(($filters['rx'] ?? '') === 'no', fn ($query) => $query->where('prescription_required', false));
    }

    public static function active(Request $request): bool
    {
        foreach (self::KEYS as $key) {
            $value = $request->query($key);
            if (is_array($value) ? array_filter($value, fn ($v) => $v !== '' && $v !== null) : ($value !== null && $value !== '')) {
                return true;
            }
        }

        return false;
    }

    /** Plain-English summary of a filter set, for sheet history. */
    public static function describe(array $filters): string
    {
        $parts = [];

        if ($q = trim((string) ($filters['q'] ?? ''))) {
            $parts[] = "matching \"{$q}\"";
        }

        if ($brands = self::list($filters['brands'] ?? [])) {
            $names = Brand::whereIn('id', array_filter($brands, 'ctype_digit'))->pluck('name')->all();
            if (in_array('none', $brands, true)) {
                $names[] = 'no brand';
            }
            $parts[] = 'brand '.implode(' / ', $names);
        }

        if ($manufacturers = self::list($filters['manufacturers'] ?? [])) {
            $parts[] = 'by '.implode(' / ', array_slice($manufacturers, 0, 5)).(count($manufacturers) > 5 ? ' +'.(count($manufacturers) - 5) : '');
        }

        if (($category = $filters['category_id'] ?? '') !== '' && $category !== null) {
            $parts[] = $category === 'none' ? 'uncategorised' : 'in '.(Category::whereKey((int) $category)->value('name') ?? 'a category');
        }

        if (in_array($filters['status'] ?? '', ['active', 'removed'], true)) {
            $parts[] = $filters['status'] === 'active' ? 'on the storefront' : 'removed from the storefront';
        }

        if (in_array($filters['rx'] ?? '', ['yes', 'no'], true)) {
            $parts[] = $filters['rx'] === 'yes' ? 'prescription only' : 'no prescription';
        }

        return $parts ? implode(', ', $parts) : 'the whole catalogue';
    }

    /** @return array<int, string> */
    private static function list(mixed $value): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($v) => trim((string) $v), (array) $value), fn ($v) => $v !== '')));
    }
}
