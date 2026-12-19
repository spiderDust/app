<?php

declare(strict_types=1);

namespace App\Importer\Support;

trait NormalizesNullableStrings
{
    private function nullableString(mixed $value): ?string
    {
        if (null === $value || '' === $value || 'N/A' === $value) {
            return null;
        }

        if (\is_string($value)) {
            return $value;
        }

        if (\is_int($value) || \is_float($value)) {
            return (string) $value;
        }

        return null;
    }
}
