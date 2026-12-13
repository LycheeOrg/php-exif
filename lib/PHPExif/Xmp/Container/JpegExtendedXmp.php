<?php

namespace PHPExif\Xmp\Container;

/**
 * Reassembles the extended XMP of a JPEG.
 *
 * A standard XMP segment holds at most 64 KiB. Writers move what does not fit
 * (large Lightroom edits: masks, retouching…) to a second packet split over
 * several APP1 segments, each one:
 *
 *     [GUID ×32][full length ×4][offset ×4][data…]
 *
 * The standard packet names the GUID of its extension in
 * `xmpNote:HasExtendedXMP`; segments of any other GUID are ignored.
 *
 * @internal
 */
final class JpegExtendedXmp
{
    private const GUID_LENGTH = 32;
    private const HEADER_LENGTH = self::GUID_LENGTH + 8;

    /**
     * @param list<string> $segments extended XMP segment payloads, without their namespace prefix
     * @param string       $guid     the value of `xmpNote:HasExtendedXMP`
     * @return string|null the extended packet; null if its segments are missing, overlap or disagree
     */
    public static function assemble(array $segments, string $guid): ?string
    {
        $fullLength = null;
        /** @var array<int, string> $parts data by offset */
        $parts = [];
        foreach ($segments as $segment) {
            if (strlen($segment) < self::HEADER_LENGTH || substr($segment, 0, self::GUID_LENGTH) !== $guid) {
                continue;
            }
            $length = BinaryFile::unsigned('N', substr($segment, self::GUID_LENGTH, 4));
            $fullLength ??= $length;
            if ($length !== $fullLength) {
                return null;
            }
            $offset = BinaryFile::unsigned('N', substr($segment, self::GUID_LENGTH + 4, 4));
            if (isset($parts[$offset])) {
                return null;
            }
            $parts[$offset] = substr($segment, self::HEADER_LENGTH);
        }
        if ($fullLength === null || $fullLength > BinaryFile::MAX_READ) {
            return null;
        }

        ksort($parts);
        $packet = '';
        foreach ($parts as $offset => $data) {
            if ($offset !== strlen($packet)) {
                return null;
            }
            $packet .= $data;
        }

        return strlen($packet) === $fullLength ? $packet : null;
    }
}
