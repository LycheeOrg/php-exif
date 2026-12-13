<?php

namespace PHPExif\LightroomEdit;

/**
 * The grain (crs:Grain*).
 *
 * A property is null when the photo does not have its setting.
 */
final readonly class Grain
{
    public function __construct(
        /** crs:GrainAmount */
        public ?int $amount = null,
        /** crs:GrainSize */
        public ?int $size = null,
        /** Roughness (crs:GrainFrequency) */
        public ?int $frequency = null,
    ) {
    }
}
