<?php

namespace PHPExif\Mapper;

use PHPExif\Contracts\MapperInterface;

/**
 * PHP Exif Mapper Abstract
 *
 * Implements common functionality for data mappers
 *
 * @category    PHPExif
 * @package     Mapper
 */
abstract class AbstractMapper implements MapperInterface
{
    public const ROUNDING_PRECISION = 12;

    /**
     * Trim whitespaces recursively
     *
     * @param mixed $data
     * @return mixed
     */
    public function trim(mixed $data): mixed
    {
        if (is_array($data)) {
            /** @var mixed $v */
            foreach ($data as $k => $v) {
                $data[$k] = $this->trim($v);
            }
        } elseif (is_string($data)) {
            $data = trim($data);
        }
        return $data;
    }

    /**
     * Normalize a boolean XMP value: true/false (any case), 1/0 or a PHP bool
     *
     * @param mixed $value
     * @return bool|null null if the value is not a recognised boolean
     */
    protected function normalizeBool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (!is_int($value) && !is_string($value)) {
            return null;
        }

        return match (strtolower(trim((string) $value))) {
            'true', '1' => true,
            'false', '0' => false,
            default => null,
        };
    }

    /**
     * Normalize a scalar value to a string, the same way PHP coerces
     * an int or a float passed to a string parameter.
     *
     * @param mixed $value
     * @return string|null null if the value is neither a string nor a number
     */
    protected function normalizeString(mixed $value): ?string
    {
        if (is_string($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return null;
    }

    /**
     * Normalize keywords (a single keyword or a list of them) to a list of strings.
     * Keywords that are neither a string nor a number are dropped.
     *
     * @param mixed $value
     * @return list<string>
     */
    protected function normalizeKeywords(mixed $value): array
    {
        $keywords = [];
        foreach (is_array($value) ? $value : [$value] as $keyword) {
            $keyword = $this->normalizeString($keyword);
            if ($keyword !== null) {
                $keywords[] = $keyword;
            }
        }

        return $keywords;
    }

    /**
     * Returns the timezone given by the first offset tag present in the raw data.
     * Later tags are only fallbacks for a missing tag, not for an invalid one.
     *
     * @param array $data The raw data
     * @param string ...$tags The offset tags (e.g. OffsetTimeOriginal), by priority
     * @return \DateTimeZone|null null if no tag is present, or the first one present is not a valid timezone
     */
    protected function extractTimezone(array $data, string ...$tags): ?\DateTimeZone
    {
        foreach ($tags as $tag) {
            if (!isset($data[$tag])) {
                continue;
            }
            $offset = $this->normalizeString($data[$tag]);
            if ($offset === null) {
                return null;
            }
            try {
                return new \DateTimeZone($offset);
            } catch (\Exception) {
                return null;
            }
        }

        return null;
    }

    /**
     * Returns the first character of a GPS reference tag in the raw data,
     * e.g. "S" for "South", or "1" / "\x01" for below sea level.
     *
     * @param array $data The raw data
     * @param string $tag The reference tag
     * @return string|null null if the tag is missing or empty
     */
    protected function extractGPSRef(array $data, string $tag): ?string
    {
        $ref = $this->normalizeString($data[$tag] ?? null);
        if ($ref === null || $ref === '') {
            return null;
        }

        return $ref[0];
    }

    /**
     * Normalize an integer value
     *
     * @param mixed $value
     * @return int|null null if the value is not numeric
     */
    protected function normalizeInt(mixed $value): ?int
    {
        if (!is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }

    /**
     * Normalize the exposure bias to EV, rounded to 2 decimals.
     * Accepts a number or a rational string such as "-2/3".
     * Rounding keeps the readers consistent: exiftool -n only
     * prints 10 significant digits, e.g. -0.6666666667.
     *
     * @param mixed $value
     * @return float|null null if the value is not a valid number or rational
     */
    protected function normalizeExposureBias(mixed $value): ?float
    {
        if (is_numeric($value)) {
            return round((float) $value, 2);
        }
        if (!is_string($value)) {
            return null;
        }

        $parts = explode('/', $value, 2);
        if (count($parts) !== 2 || !is_numeric($parts[0]) || !is_numeric($parts[1]) || (float) $parts[1] === 0.0) {
            return null;
        }

        return round((float) $parts[0] / (float) $parts[1], 2);
    }

    /**
     * Normalize a rational, "35/10", or a plain number to a float.
     *
     * @param mixed $value
     * @return float|null null if the value is neither, its denominator is 0,
     *                    or it overflows a float ("1e309")
     */
    protected function normalizeRational(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            $number = (float) $value;
        } elseif (is_string($value)) {
            $parts = explode('/', trim($value), 2);
            if (!is_numeric($parts[0])) {
                return null;
            }
            if (isset($parts[1]) && (!is_numeric($parts[1]) || (float) $parts[1] === 0.0)) {
                return null;
            }
            $number = isset($parts[1]) ? (float) $parts[0] / (float) $parts[1] : (float) $parts[0];
        } else {
            return null;
        }

        return is_finite($number) ? $number : null;
    }

    /**
     * Formats an exposure time in seconds the way exiftool prints it:
     * "1/200" below a quarter of a second, "0.5" or "2" above.
     * Based on the PrintExposureTime subroutine of exiftool.
     */
    protected function formatExposureTime(float $seconds): string
    {
        if ($seconds < 0.25001 && $seconds > 0) {
            return sprintf('1/%d', intval(0.5 + 1 / $seconds));
        }

        $formatted = sprintf('%.1f', $seconds);

        return str_ends_with($formatted, '.0') ? substr($formatted, 0, -2) : $formatted;
    }

    /**
     * Normalize the EXIF white balance mode: 0 = auto, 1 = manual.
     * Accepts the numeric code or the exiftool labels "Auto" and "Manual".
     *
     * @param mixed $value
     * @return int|null null if the value is not recognised
     */
    protected function normalizeWhiteBalance(mixed $value): ?int
    {
        if (is_string($value)) {
            switch (strtolower($value)) {
                case 'auto':
                    return 0;
                case 'manual':
                    return 1;
            }
        }

        return $this->normalizeInt($value);
    }
}
