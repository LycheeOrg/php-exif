<?php

namespace PHPExif\Xmp\Container;

/**
 * XMP in an ISO base media file, found in the first of:
 *
 *  - a top-level `uuid` box with the XMP UUID (MP4, CR3),
 *  - an item of type `mime` and content type `application/rdf+xml` in the
 *    top-level `meta` box, located by its `iloc` entry (HEIF, HEIC, AVIF),
 *  - a `moov/udta/XMP_` box (QuickTime), or an XMP `uuid` box in `moov`.
 *
 * Only box headers are read while walking, so the media data is skipped.
 *
 * @internal
 */
final class Isobmff
{
    private const XMP_UUID = "\xBE\x7A\xCF\xCB\x97\xA9\x42\xE8\x9C\x71\x99\x94\x91\xE3\xAF\xAC";
    private const XMP_CONTENT_TYPE = 'application/rdf+xml';

    /**
     * Boxes a file may start with. ISO files start with `ftyp`, which QuickTime
     * made optional: older movies start straight with one of the others.
     */
    private const FIRST_BOXES = ['ftyp', 'moov', 'mdat', 'wide', 'free', 'skip', 'pnot'];

    /**
     * Most boxes walked at one level: real files have a few dozen.
     */
    private const MAX_BOXES = 1024;

    /**
     * Most items looked through in `iinf` and `iloc`: a 48 MP HEIC has about 60.
     */
    public const MAX_ITEMS = 4096;

    /**
     * Most extents of the XMP item: real files store it in one.
     */
    public const MAX_EXTENTS = 64;

    /**
     * Sizes, in bytes, an `iloc` box allows for its offsets, lengths and indexes.
     */
    private const FIELD_SIZES = [0, 4, 8];

    /**
     * Item construction methods: offsets in the file, or in the `idat` box.
     */
    private const FILE_OFFSET = 0;
    private const IDAT_OFFSET = 1;

    public static function matches(string $head): bool
    {
        return in_array(substr($head, 4, 4), self::FIRST_BOXES, true);
    }

    public static function read(BinaryFile $file): ?string
    {
        foreach (self::boxes($file, 0, $file->size) as [$type, $start, $end]) {
            $xmp = match ($type) {
                'uuid' => self::uuidXmp($file, $start, $end),
                'meta' => self::itemXmp($file, $start, $end),
                'moov' => self::movieXmp($file, $start, $end),
                default => null,
            };
            if ($xmp !== null) {
                return $xmp;
            }
        }

        return null;
    }

    /**
     * Boxes laid out between `$start` and `$end`.
     *
     * @return \Generator<int, array{string, int, int}> type, start and end of the payload of each box
     */
    private static function boxes(BinaryFile $file, int $start, int $end): \Generator
    {
        $offset = $start;
        for ($count = 0; $count < self::MAX_BOXES && $offset + 8 <= $end; $count++) {
            $size = $file->uint32($offset);
            $type = $file->read($offset + 4, 4);
            $header = 8;
            if ($size === 1) {
                $size = $file->uint64($offset + 8);
                $header = 16;
            } elseif ($size === 0) {
                // The last box runs to the end of its parent.
                $size = $end - $offset;
            }
            if ($size < $header || $size > $end - $offset) {
                return;
            }

            yield [$type, $offset + $header, $offset + $size];
            $offset += $size;
        }
    }

    private static function uuidXmp(BinaryFile $file, int $start, int $end): ?string
    {
        if ($end - $start < 16 || $file->read($start, 16) !== self::XMP_UUID) {
            return null;
        }

        return $file->read($start + 16, $end - $start - 16);
    }

    private static function movieXmp(BinaryFile $file, int $start, int $end): ?string
    {
        foreach (self::boxes($file, $start, $end) as [$type, $boxStart, $boxEnd]) {
            $xmp = match ($type) {
                'uuid' => self::uuidXmp($file, $boxStart, $boxEnd),
                'udta' => self::userDataXmp($file, $boxStart, $boxEnd),
                default => null,
            };
            if ($xmp !== null) {
                return $xmp;
            }
        }

        return null;
    }

    private static function userDataXmp(BinaryFile $file, int $start, int $end): ?string
    {
        foreach (self::boxes($file, $start, $end) as [$type, $boxStart, $boxEnd]) {
            if ($type === 'XMP_') {
                return $file->read($boxStart, $boxEnd - $boxStart);
            }
        }

        return null;
    }

    /**
     * The XMP item of a HEIF `meta` box.
     */
    private static function itemXmp(BinaryFile $file, int $start, int $end): ?string
    {
        /** @var array<string, array{int, int}> $children */
        $children = [];
        // `meta` is a full box: its version and flags come before its children.
        foreach (self::boxes($file, $start + 4, $end) as [$type, $boxStart, $boxEnd]) {
            $children[$type] ??= [$boxStart, $boxEnd];
        }
        if (!isset($children['iinf'], $children['iloc'])) {
            return null;
        }

        $item = self::xmpItem(new ByteReader(self::payload($file, $children['iinf'])));
        $locations = new ByteReader(self::payload($file, $children['iloc']));
        $location = $item === null ? null : self::location($locations, $item);
        if ($location === null) {
            return null;
        }

        [$method, $extents] = $location;
        $bounds = match ($method) {
            self::FILE_OFFSET => [0, $file->size],
            self::IDAT_OFFSET => $children['idat'] ?? null,
            default => null,
        };

        return $bounds === null ? null : self::extents($file, $bounds, $extents);
    }

    /**
     * @param array{int, int} $box start and end of the payload
     */
    private static function payload(BinaryFile $file, array $box): string
    {
        return $file->read($box[0], $box[1] - $box[0]);
    }

    /**
     * @param array{int, int}             $bounds  start and end of the data the offsets are relative to
     * @param list<array{int, int}>       $extents offset and length of each extent
     */
    private static function extents(BinaryFile $file, array $bounds, array $extents): ?string
    {
        [$start, $end] = $bounds;
        $xmp = '';
        foreach ($extents as [$offset, $length]) {
            // A length of 0 means "the whole data", never used for XMP items.
            if ($length === 0 || $offset > $end - $start - $length) {
                return null;
            }
            $xmp .= $file->read($start + $offset, $length);
            if (strlen($xmp) > BinaryFile::MAX_READ) {
                return null;
            }
        }

        return $xmp;
    }

    /**
     * @return int|null ID of the XMP item listed in an `iinf` box
     */
    private static function xmpItem(ByteReader $iinf): ?int
    {
        $version = $iinf->uint8();
        $iinf->bytes(3);
        $count = $version === 0 ? $iinf->uint16() : $iinf->uint32();
        for ($i = 0; $i < $count && $i < self::MAX_ITEMS; $i++) {
            $size = $iinf->uint32();
            $type = $iinf->bytes(4);
            if ($size < 8) {
                return null;
            }
            $entry = new ByteReader($iinf->bytes($size - 8));
            $item = $type === 'infe' ? self::xmpItemOf($entry) : null;
            if ($item !== null) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @return int|null the ID of the item an `infe` box describes, if it is XMP
     */
    private static function xmpItemOf(ByteReader $infe): ?int
    {
        $version = $infe->uint8();
        $infe->bytes(3);
        if ($version >= 2) {
            $item = $version === 2 ? $infe->uint16() : $infe->uint32();
            $infe->uint16();
            if ($infe->bytes(4) !== 'mime') {
                return null;
            }
        } else {
            $item = $infe->uint16();
            $infe->uint16();
        }
        // Item name, then content type.
        $infe->string();

        return $infe->string() === self::XMP_CONTENT_TYPE ? $item : null;
    }

    /**
     * @return array{int, list<array{int, int}>}|null construction method and
     *         extents (offset, length) of an item, from an `iloc` box
     */
    private static function location(ByteReader $iloc, int $item): ?array
    {
        $version = $iloc->uint8();
        $iloc->bytes(3);
        $sizes = $iloc->uint8();
        $offsetSize = $sizes >> 4;
        $lengthSize = $sizes & 0x0F;
        $sizes = $iloc->uint8();
        $baseOffsetSize = $sizes >> 4;
        $indexSize = $version === 0 ? 0 : $sizes & 0x0F;
        foreach ([$offsetSize, $lengthSize, $baseOffsetSize, $indexSize] as $size) {
            if (!in_array($size, self::FIELD_SIZES, true)) {
                return null;
            }
        }
        $count = $version < 2 ? $iloc->uint16() : $iloc->uint32();

        for ($i = 0; $i < $count && $i < self::MAX_ITEMS; $i++) {
            $id = $version < 2 ? $iloc->uint16() : $iloc->uint32();
            $method = $version === 0 ? self::FILE_OFFSET : $iloc->uint16() & 0x0F;
            $isInThisFile = $iloc->uint16() === 0;
            $baseOffset = $iloc->uint($baseOffsetSize);
            $extentCount = $iloc->uint16();
            if ($id !== $item) {
                // Skipped whole: a crafted entry may list thousands of empty extents.
                $iloc->bytes($extentCount * ($indexSize + $offsetSize + $lengthSize));
                continue;
            }
            if (!$isInThisFile || $extentCount > self::MAX_EXTENTS) {
                return null;
            }

            $extents = [];
            for ($e = 0; $e < $extentCount; $e++) {
                $iloc->uint($indexSize);
                $offset = $baseOffset + $iloc->uint($offsetSize);
                $extents[] = [$offset, $iloc->uint($lengthSize)];
            }

            return [$method, $extents];
        }

        return null;
    }
}
