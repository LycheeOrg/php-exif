<?php

namespace PHPExif\LightroomEdit;

/**
 * The calibration: shadow tint, and hue and saturation of the red, green and blue primaries.
 *
 * A property is null when the photo does not have its setting.
 */
final readonly class Calibration
{
    public function __construct(
        /** crs:ShadowTint */
        public ?int $shadowTint = null,
        /** crs:RedHue */
        public ?int $redHue = null,
        /** crs:RedSaturation */
        public ?int $redSaturation = null,
        /** crs:GreenHue */
        public ?int $greenHue = null,
        /** crs:GreenSaturation */
        public ?int $greenSaturation = null,
        /** crs:BlueHue */
        public ?int $blueHue = null,
        /** crs:BlueSaturation */
        public ?int $blueSaturation = null,
    ) {
    }
}
