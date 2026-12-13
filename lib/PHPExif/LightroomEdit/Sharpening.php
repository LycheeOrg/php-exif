<?php

namespace PHPExif\LightroomEdit;

/**
 * The sharpening.
 *
 * A property is null when the photo does not have its setting.
 */
final readonly class Sharpening
{
    public function __construct(
        /** Amount (crs:Sharpness) */
        public ?int $amount = null,
        /** Radius in pixels (crs:SharpenRadius) */
        public ?float $radius = null,
        /** Detail (crs:SharpenDetail) */
        public ?int $detail = null,
        /** Masking (crs:SharpenEdgeMasking) */
        public ?int $masking = null,
    ) {
    }
}
