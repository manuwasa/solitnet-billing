<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Indonesian phone-number normalization, shared so every place that stores, sends,
 * or matches a number agrees on the format (was duplicated/divergent across
 * WablasApi, CustomerBillingController, and the customer portal login).
 */
class Phone
{
    /** Canonical 62xxxxxxxx form (digits only, leading 0 → 62, bare → 62-prefixed). */
    public static function normalize(?string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $phone);
        if ($phone === '') {
            return '';
        }
        if (str_starts_with($phone, '0')) {
            return '62'.substr($phone, 1);
        }
        if (! str_starts_with($phone, '62')) {
            return '62'.$phone;
        }

        return $phone;
    }

    /**
     * All plausible stored representations of a typed number — the raw input, the
     * canonical 62-form, and the local 0-form — so a lookup matches regardless of
     * whether the number was stored as 08xxx or 628xxx.
     *
     * @return list<string>
     */
    public static function candidates(string $value): array
    {
        $value = trim($value);
        $out = [$value];

        $e164 = self::normalize($value);
        if ($e164 !== '') {
            $out[] = $e164;
            if (str_starts_with($e164, '62')) {
                $out[] = '0'.substr($e164, 2);
            }
        }

        return array_values(array_unique(array_filter($out, fn ($v) => $v !== '')));
    }
}
