<?php

namespace PHPExif\Xmp;

use PHPExif\Mapper\Xmp as XmpMapper;
use PHPExif\Xmp;
use Psr\Log\LoggerInterface;

/**
 * Reads the XMP metadata of a file, independently of the EXIF adapter: the
 * packet embedded in the file and, if asked, its sidecar.
 *
 * @phpstan-import-type XmpValue from XmpParser
 * @phpstan-import-type XmpData from Xmp
 */
final class XmpReader
{
    /**
     * @param string $path        path of the file
     * @param bool   $withSidecar also read the sidecar (`photo.jpg.xmp` or `photo.xmp`); its
     *                            properties win over the embedded ones, as it holds the latest edits
     * @param LoggerInterface|null $logger receives the errors met while reading the file or its sidecar
     * @return Xmp|null null if there is no XMP
     */
    public static function fromFile(string $path, bool $withSidecar = false, ?LoggerInterface $logger = null): ?Xmp
    {
        $properties = EmbeddedXmp::read($path, $logger);
        if ($withSidecar) {
            $properties = array_replace($properties, XmpSidecar::read($path, $logger));
        }

        return self::fromProperties($properties);
    }

    /**
     * @param string $packet an XMP packet or document, e.g. the content of an .xmp file
     * @return Xmp|null null if it is not well-formed XMP or has no property
     */
    public static function fromString(string $packet): ?Xmp
    {
        return self::fromProperties(XmpParser::parse($packet));
    }

    /**
     * @param array<string, XmpValue> $properties
     */
    private static function fromProperties(array $properties): ?Xmp
    {
        if ($properties === []) {
            return null;
        }

        /** @var XmpData $data */
        $data = (new XmpMapper())->mapRawData($properties);

        return new Xmp($data, $properties);
    }
}
