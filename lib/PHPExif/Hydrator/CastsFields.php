<?php

namespace PHPExif\Hydrator;

use DateTime;

/**
 * Reads a field of mapped data as the type of the property it is for.
 *
 * Numbers and numeric strings are converted as PHP converts arguments
 * (500 => "500", "8848" => 8848.0). A value that is missing, empty or of
 * another type gives null, as the field has no value then.
 *
 * @internal
 * @category    PHPExif
 * @package     Hydrator
 */
trait CastsFields
{
    /**
     * @param array<array-key, mixed> $data
     */
    private static function asString(array $data, string $field): ?string
    {
        $value = $data[$field] ?? null;
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function asInt(array $data, string $field): ?int
    {
        $value = $data[$field] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function asFloat(array $data, string $field): ?float
    {
        $value = $data[$field] ?? null;

        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function asBool(array $data, string $field): ?bool
    {
        $value = $data[$field] ?? null;

        return is_bool($value) ? $value : null;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function asDate(array $data, string $field): ?DateTime
    {
        $value = $data[$field] ?? null;

        return $value instanceof DateTime ? $value : null;
    }

    /**
     * A list of strings: a single value is a list of one. Items that are
     * neither strings nor numbers are left out.
     *
     * @param array<array-key, mixed> $data
     * @return list<string>|null null if there is no item
     */
    private static function asList(array $data, string $field): ?array
    {
        $value = $data[$field] ?? null;
        $items = [];
        foreach (is_array($value) ? $value : [$value] as $item) {
            if (is_int($item) || is_float($item) || (is_string($item) && $item !== '')) {
                $items[] = (string) $item;
            }
        }

        return $items === [] ? null : $items;
    }
}
