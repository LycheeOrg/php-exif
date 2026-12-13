<?php

namespace PHPExif\Xmp;

use PHPExif\Xmp\Container\BinaryFile;
use Psr\Log\LoggerInterface;

use function Safe\file_get_contents;
use function Safe\filesize;

/**
 * Finds and reads the XMP sidecar of a file.
 *
 * Two names are in use: `photo.jpg.xmp` (darktable, digiKam) and
 * `photo.xmp` (Lightroom, Camera Raw, Capture One, Exiv2). The first is
 * looked for first, as `photo.xmp` may be shared by a raw file and the
 * JPEG shot with it. Both extensions are tried in lower and upper case.
 *
 * @phpstan-import-type XmpValue from XmpParser
 */
final class XmpSidecar
{
    /**
     * @param string $path path of the file
     * @return list<string> paths its sidecar may have, by priority
     */
    public static function candidates(string $path): array
    {
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $stem = $extension === '' ? $path : substr($path, 0, -strlen($extension) - 1);
        $candidates = [$path . '.xmp', $path . '.XMP', $stem . '.xmp', $stem . '.XMP'];

        $isOther = static fn (string $candidate): bool => $candidate !== $path;

        return array_values(array_unique(array_filter($candidates, $isOther)));
    }

    /**
     * @param string $path path of the file
     * @return string|null path of its sidecar, null if it has none
     */
    public static function find(string $path): ?string
    {
        foreach (self::candidates($path) as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param string $path path of the file
     * @param LoggerInterface|null $logger receives the error, should the sidecar fail to be read
     * @return array<string, XmpValue> the XMP properties of its sidecar; empty if it has none
     */
    public static function read(string $path, ?LoggerInterface $logger = null): array
    {
        $sidecar = self::find($path);
        if ($sidecar === null) {
            return [];
        }

        try {
            if (filesize($sidecar) > BinaryFile::MAX_READ) {
                return [];
            }
            // Bounded too, in case the file grew since its size was checked.
            $xml = file_get_contents($sidecar, false, null, 0, BinaryFile::MAX_READ + 1);

            return strlen($xml) > BinaryFile::MAX_READ ? [] : XmpParser::parse($xml);
        } catch (\Throwable $e) {
            $logger?->warning(
                sprintf('PHPExif: could not read the XMP sidecar %s: %s', $sidecar, $e->getMessage()),
                ['exception' => $e, 'file' => $sidecar],
            );

            return [];
        }
    }
}
