<?php

namespace PHPExif\Xmp\Container;

/**
 * XMP in a WebP: the `XMP ` chunk of the RIFF container (extended format).
 * Only chunks within the size the RIFF header declares are read: bytes after
 * it are trailing data, not chunks.
 *
 * The walk gives up after {@see MAX_CHUNKS} chunks, so a crafted file of
 * empty chunks cannot keep it busy for long.
 *
 * @internal
 */
final class Webp
{
    /**
     * Most chunks walked: an animation has one per frame.
     */
    public const MAX_CHUNKS = 100000;

    private const HEADER_LENGTH = 12;

    /**
     * The RIFF size counts the bytes after itself: from the `WEBP` signature.
     */
    private const RIFF_SIZE_OFFSET = 4;

    public static function matches(string $head): bool
    {
        return str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP';
    }

    public static function read(BinaryFile $file): ?string
    {
        $end = min($file->size, self::RIFF_SIZE_OFFSET + 4 + $file->uint32(self::RIFF_SIZE_OFFSET, false));
        $offset = self::HEADER_LENGTH;
        for ($chunks = 0; $chunks < self::MAX_CHUNKS && $offset + 8 <= $end; $chunks++) {
            $type = $file->read($offset, 4);
            $length = $file->uint32($offset + 4, false);
            if ($length > $end - $offset - 8) {
                return null;
            }
            if ($type === 'XMP ') {
                return $file->read($offset + 8, $length);
            }
            // Chunks are padded to an even size.
            $offset += 8 + $length + ($length & 1);
        }

        return null;
    }
}
