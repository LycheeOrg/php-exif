<?php

namespace PHPExif\Xmp\Container;

use function Safe\unpack;

/**
 * XMP in a TIFF, or in a TIFF-based raw file (DNG, CR2, NEF, ARW…): tag 700
 * of the first image file directory.
 *
 * @internal
 */
final class Tiff
{
    private const TAG_XMP = 700;
    private const ENTRY_LENGTH = 12;
    private const MAX_ENTRIES = 4096;

    /**
     * Field types XMP is stored as: BYTE, ASCII, UNDEFINED. All count bytes.
     */
    private const BYTE_TYPES = [1, 2, 7];

    public static function matches(string $head): bool
    {
        return str_starts_with($head, "II*\x00") || str_starts_with($head, "MM\x00*");
    }

    public static function read(BinaryFile $file): ?string
    {
        $bigEndian = $file->read(0, 2) === 'MM';
        $directory = $file->uint32(4, $bigEndian);
        $count = $file->uint16($directory, $bigEndian);
        if ($count > self::MAX_ENTRIES) {
            return null;
        }

        $entries = $file->read($directory + 2, $count * self::ENTRY_LENGTH);
        $format = $bigEndian ? 'ntag/ntype/Ncount/Nvalue' : 'vtag/vtype/Vcount/Vvalue';
        for ($i = 0; $i < $count; $i++) {
            /** @var array{tag: int, type: int, count: int, value: int} $entry */
            $entry = unpack($format, $entries, $i * self::ENTRY_LENGTH);
            if ($entry['tag'] !== self::TAG_XMP) {
                continue;
            }
            if (!in_array($entry['type'], self::BYTE_TYPES, true)) {
                return null;
            }

            // Up to four bytes are stored in the entry itself.
            $xmp = $entry['count'] <= 4
                ? substr($entries, $i * self::ENTRY_LENGTH + 8, $entry['count'])
                : $file->read($entry['value'], $entry['count']);

            return rtrim($xmp, "\x00");
        }

        return null;
    }
}
