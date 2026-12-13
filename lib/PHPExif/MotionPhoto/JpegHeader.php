<?php

namespace PHPExif\MotionPhoto;

/**
 * Result of {@see JpegXmpReader::read()}.
 */
final readonly class JpegHeader
{
    /**
     * @param string|null  $xmp             the first standard XMP packet, without its namespace prefix
     * @param int          $imageDataOffset offset of the start-of-scan marker, i.e. where the header ends
     * @param list<string> $extendedXmp     the extended XMP segments, without their namespace prefix,
     *                                      if they were asked for: GUID, full length, offset, then data
     */
    public function __construct(
        public ?string $xmp,
        public int $imageDataOffset,
        public array $extendedXmp = [],
    ) {
    }
}
