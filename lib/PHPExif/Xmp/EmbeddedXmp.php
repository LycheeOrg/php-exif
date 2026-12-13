<?php

namespace PHPExif\Xmp;

use PHPExif\MotionPhoto\JpegXmpReader;
use PHPExif\Xmp\Container\BinaryFile;
use PHPExif\Xmp\Container\Isobmff;
use PHPExif\Xmp\Container\JpegExtendedXmp;
use PHPExif\Xmp\Container\Png;
use PHPExif\Xmp\Container\Tiff;
use PHPExif\Xmp\Container\Webp;
use Psr\Log\LoggerInterface;

use function Safe\fclose;
use function Safe\filesize;
use function Safe\fopen;

/**
 * Reads the XMP packet embedded in a file.
 *
 * The format is told by the first bytes of the file, not its extension:
 * JPEG (with its extended XMP), PNG, WebP, TIFF and TIFF-based raw files,
 * and ISO base media files (HEIF, HEIC, AVIF, MP4, MOV, CR3). Other formats
 * yield no XMP.
 *
 * @phpstan-import-type XmpValue from XmpParser
 */
final class EmbeddedXmp
{
    private const JPEG = "\xFF\xD8\xFF";
    private const HEAD_LENGTH = 12;
    private const EXTENDED_XMP_GUID = 'xmpNote:HasExtendedXMP';

    /**
     * @param string $path path of the file
     * @param LoggerInterface|null $logger receives the error, should the file fail to be read
     * @return array<string, XmpValue> the XMP properties; empty if there is no XMP or it cannot be read
     */
    public static function read(string $path, ?LoggerInterface $logger = null): array
    {
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }

        // Opened inside the try: the file may go away after the checks above.
        $stream = null;
        try {
            $stream = fopen($path, 'rb');

            return self::fromStream($stream, filesize($path));
        } catch (\Throwable $e) {
            $logger?->warning(
                sprintf('PHPExif: could not read the XMP embedded in %s: %s', $path, $e->getMessage()),
                ['exception' => $e, 'file' => $path],
            );

            return [];
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    /**
     * @param resource $stream
     * @return array<string, XmpValue>
     */
    private static function fromStream($stream, int $size): array
    {
        $file = new BinaryFile($stream, $size);
        $head = $file->read(0, min(self::HEAD_LENGTH, $size));
        if (str_starts_with($head, self::JPEG)) {
            fseek($stream, 0);

            return self::jpeg($stream, $size);
        }

        $packet = match (true) {
            Png::matches($head) => Png::read($file),
            Webp::matches($head) => Webp::read($file),
            Tiff::matches($head) => Tiff::read($file),
            Isobmff::matches($head) => Isobmff::read($file),
            default => null,
        };

        return $packet === null ? [] : XmpParser::parse($packet);
    }

    /**
     * The standard packet of a JPEG, completed by its extended XMP if it has one.
     *
     * @param resource $stream
     * @return array<string, XmpValue>
     */
    private static function jpeg($stream, int $size): array
    {
        $header = JpegXmpReader::read($stream, $size, true);
        if ($header === null || $header->xmp === null) {
            return [];
        }

        $properties = XmpParser::parse($header->xmp);
        $guid = $properties[self::EXTENDED_XMP_GUID] ?? null;
        $extended = is_string($guid) ? JpegExtendedXmp::assemble($header->extendedXmp, $guid) : null;

        return $extended === null ? $properties : $properties + XmpParser::parse($extended);
    }
}
