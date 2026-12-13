<?php

namespace PHPExif\LightroomEdit;

/**
 * The crop: edges as fractions of the width and height of the photo, 0 to 1.
 */
final readonly class Crop
{
    public function __construct(
        /** crs:CropTop */
        public float $top,
        /** crs:CropLeft */
        public float $left,
        /** crs:CropBottom */
        public float $bottom,
        /** crs:CropRight */
        public float $right,
        /** Angle in degrees (crs:CropAngle), 0.0 if not written */
        public float $angle,
    ) {
    }
}
