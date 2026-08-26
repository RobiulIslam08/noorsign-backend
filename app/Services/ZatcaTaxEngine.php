<?php

namespace App\Services;

class ZatcaTaxEngine
{
    public const VAT_RATE = 0.15;
    public const VAT_DIVISOR = 1.15;
    public const VAT_RATE_LABEL = '15%';

    public static function roundMoney(float|int|string|null $value): float
    {
        return round(max(0, (float) $value), 2, PHP_ROUND_HALF_UP);
    }

    public static function calculate(
        float|int|string|null $regularPrice,
        float|int|string|null $discountAmount = 0,
        float|int|string|null $paidAmount = 0,
        string $currency = 'SAR'
    ): array {
        $regular = self::roundMoney($regularPrice);
        $discount = self::roundMoney(min(max(0, (float) $discountAmount), $regular));
        $finalInclusive = self::roundMoney($regular - $discount);
        $subtotalExclusive = self::roundMoney($finalInclusive / self::VAT_DIVISOR);
        $vatAmount = self::roundMoney($finalInclusive - $subtotalExclusive);
        $paid = self::roundMoney(min(max(0, (float) $paidAmount), $finalInclusive));
        $due = self::roundMoney(max(0, $finalInclusive - $paid));

        if ($paid <= 0) {
            $status = 'pending';
        } elseif ($due <= 0) {
            $status = 'paid';
        } else {
            $status = 'due';
        }

        return [
            'currency' => $currency,
            'regular_price' => $regular,
            'discount_amount' => $discount,
            'final_inclusive_price' => $finalInclusive,
            'subtotal_exclusive_vat' => $subtotalExclusive,
            'vat_rate' => self::VAT_RATE_LABEL,
            'vat_amount' => $vatAmount,
            'total_payable' => $finalInclusive,
            'paid_amount' => $paid,
            'due_amount' => $due,
            'status' => $status,
        ];
    }

    public static function statusLabel(string $status): string
    {
        return match (strtolower($status)) {
            'paid' => 'Paid',
            'due' => 'Due',
            default => 'Pending',
        };
    }
}
