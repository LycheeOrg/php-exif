<?php

namespace PHPExif\Xmp\Container;

/**
 * XMP in a PNG: an `iTXt` chunk with the keyword `XML:com.adobe.xmp`,
 * before or after the image data.
 *
 * Chunks are walked by their length, so the image data is skipped, not read.
 * The walk gives up after {@see MAX_CHUNKS} chunks, so a crafted file of
 * empty chunks cannot keep it busy for long.
 *
 * @internal
 */
final class Png
{
    public const SIGNATURE = "\x89PNG\r\n\x1A\n";

    /**
     * Most chunks walked: an 800 MB image split in 8 KiB data chunks, the
     * libpng default, has 100,000.
     */
    public const MAX_CHUNKS = 100000;

    private const KEYWORD = "XML:com.adobe.xmp\x00";
    private const CHUNK_OVERHEAD = 12;

    public static function matches(string $head): bool
    {
        return str_starts_with($head, self::SIGNATURE);
    }

    public static function read(BinaryFile $file): ?string
    {
        $offset = strlen(self::SIGNATURE);
        for ($chunks = 0; $chunks < self::MAX_CHUNKS && $offset + self::CHUNK_OVERHEAD <= $file->size; $chunks++) {
            $length = $file->uint32($offset);
            $type = $file->read($offset + 4, 4);
            $data = $offset + 8;
            if ($type === 'IEND') {
                return null;
            }
            if ($type === 'iTXt' && self::isXmp($file, $data, $length)) {
                return self::text($file->read($data, $length));
            }
            $offset = $data + $length + 4;
        }

        return null;
    }

    private static function isXmp(BinaryFile $file, int $data, int $length): bool
    {
        return $length >= strlen(self::KEYWORD) && $file->read($data, strlen(self::KEYWORD)) === self::KEYWORD;
    }

    /**
     * Text of an `iTXt` chunk: keyword, compression flag and method,
     * language tag, translated keyword, then the (possibly zlib-compressed) text.
     */
    private static function text(string $chunk): ?string
    {
        $reader = new ByteReader($chunk);
        $reader->string();
        $isCompressed = $reader->uint8() === 1;
        $method = $reader->uint8();
        $reader->string();
        $reader->string();
        $text = $reader->bytes($reader->remaining());
        if (!$isCompressed) {
            return $text;
        }
        if ($method !== 0 || !function_exists('gzuncompress')) {
            return null;
        }

        // Not Safe: it raises a warning on corrupt data, which applications may turn into an exception.
        // @phpstan-ignore symplify.forbiddenNode, theCodingMachineSafe.function
        $inflated = @\gzuncompress($text, BinaryFile::MAX_READ);

        return $inflated === false ? null : $inflated;
    }
}
