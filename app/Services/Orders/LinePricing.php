<?php

namespace App\Services\Orders;

use RuntimeException;

/**
 * What one medicine line costs when the admin or a franchise creates the
 * order: price x quantity, less an optional discount on that medicine,
 * plus tax on what's left.
 *
 * Used by every way staff create an order (POS, phone/delivery orders,
 * orders from a prescription, Claude) so a discount works out the same
 * wherever it's given.
 */
final class LinePricing
{
    public const array DISCOUNT_TYPES = ['percent', 'amount'];

    /**
     * @param  ?string  $discountType  'percent' (of the line) or 'amount' (rupees off the whole line)
     * @return array{gross: float, discount: float, discount_percentage: ?float, tax: float, total: float}
     *
     * @throws RuntimeException when the discount isn't possible
     */
    public static function price(
        float $unitPrice,
        int $quantity,
        float $taxPercentage,
        ?string $discountType = null,
        float|int|string|null $discountValue = null,
        string $name = 'this medicine',
    ): array {
        $gross = round($unitPrice * $quantity, 2);
        $value = self::number($discountValue, $name);
        $percentage = null;
        $discount = 0.0;

        if ($value > 0) {
            if ($discountType === 'amount') {
                $discount = round($value, 2);

                if ($discount > $gross) {
                    throw new RuntimeException("The discount on {$name} (₹".number_format($discount, 2).') is more than the line itself (₹'.number_format($gross, 2).').');
                }
            } elseif ($discountType === null || $discountType === 'percent') {
                if ($value > 100) {
                    throw new RuntimeException("The discount on {$name} can't be more than 100%.");
                }

                $percentage = round($value, 2);
                $discount = round($gross * $percentage / 100, 2);
            } else {
                throw new RuntimeException('A discount is either a percentage or an amount.');
            }
        }

        $taxable = round($gross - $discount, 2);
        $tax = round($taxable * $taxPercentage / 100, 2);

        return [
            'gross' => $gross,
            'discount' => $discount,
            'discount_percentage' => $percentage,
            'tax' => $tax,
            'total' => round($taxable + $tax, 2),
        ];
    }

    /**
     * The same product added twice becomes one line - unless the two carry
     * different discounts, which stay separate so each is billed as given.
     *
     * @param  array<int, array{product_id: int, quantity: int, discount_type?: ?string, discount_value?: mixed}>  $items
     * @return list<array{product_id: int, quantity: int, discount_type: ?string, discount_value: ?float}>
     */
    public static function combine(array $items): array
    {
        return collect($items)
            ->map(function ($item) {
                $value = self::number($item['discount_value'] ?? null, 'a medicine');

                return [
                    'product_id' => (int) $item['product_id'],
                    'quantity' => (int) $item['quantity'],
                    'discount_type' => $value > 0 ? ($item['discount_type'] ?? 'percent') : null,
                    'discount_value' => $value > 0 ? $value : null,
                ];
            })
            // Rupee discounts on the same product add up; percentages only
            // merge when they're the same percentage.
            ->groupBy(fn ($item) => $item['product_id'].'|'.$item['discount_type'].'|'.($item['discount_type'] === 'percent' ? $item['discount_value'] : ''))
            ->map(fn ($lines) => [
                'product_id' => $lines[0]['product_id'],
                'quantity' => (int) $lines->sum('quantity'),
                'discount_type' => $lines[0]['discount_type'],
                'discount_value' => $lines[0]['discount_type'] === 'amount' ? (float) $lines->sum('discount_value') : $lines[0]['discount_value'],
            ])
            ->values()
            ->all();
    }

    private static function number(mixed $value, string $name): float
    {
        if ($value === null || trim((string) $value) === '') {
            return 0.0;
        }

        if (! is_numeric($value) || (float) $value < 0) {
            throw new RuntimeException("Enter a valid discount for {$name}.");
        }

        return (float) $value;
    }
}
