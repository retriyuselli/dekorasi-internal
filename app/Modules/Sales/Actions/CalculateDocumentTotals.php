<?php

namespace App\Modules\Sales\Actions;

use App\Support\Money;

/**
 * Menghitung baris, subtotal, diskon, PPN, dan total untuk penawaran maupun invoice.
 */
final class CalculateDocumentTotals
{
    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array{lines: list<array<string, mixed>>, subtotal: float, discount: float, tax_amount: float, total: float}
     */
    public static function execute(array $lines, int|float|string|null $discount, int|float|string|null $taxPercent): array
    {
        $normalized = [];
        $subtotal = 0.0;

        foreach ($lines as $line) {
            $description = trim((string) ($line['description'] ?? ''));

            if ($description === '') {
                continue;
            }

            $quantity = Money::amount($line['quantity'] ?? 0);
            $unitPrice = Money::amount($line['unit_price'] ?? 0);
            $lineTotal = round($quantity * $unitPrice, 2);

            $subtotal += $lineTotal;

            $normalized[] = [
                'product_id' => $line['product_id'] ?? null,
                'vendor_item_id' => $line['vendor_item_id'] ?? null,
                'description' => $description,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'cost_price' => Money::amount($line['cost_price'] ?? 0),
                'line_total' => $lineTotal,
                'sort_order' => count($normalized) + 1,
            ];
        }

        $discountAmount = min(max(Money::amount($discount), 0), $subtotal);
        $taxable = $subtotal - $discountAmount;
        $taxAmount = round($taxable * Money::amount($taxPercent) / 100, 2);

        return [
            'lines' => $normalized,
            'subtotal' => round($subtotal, 2),
            'discount' => round($discountAmount, 2),
            'tax_amount' => $taxAmount,
            'total' => round($taxable + $taxAmount, 2),
        ];
    }
}
