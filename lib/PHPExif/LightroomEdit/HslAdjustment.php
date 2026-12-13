<?php

namespace PHPExif\LightroomEdit;

/**
 * The adjustment of a colour in the HSL / Color Mixer panel.
 *
 * A property is null when the photo does not have its setting.
 */
final readonly class HslAdjustment
{
    public function __construct(
        /** Hue, -100 to 100 (crs:HueAdjustment*) */
        public ?int $hue = null,
        /** Saturation, -100 to 100 (crs:SaturationAdjustment*) */
        public ?int $saturation = null,
        /** Luminance, -100 to 100 (crs:LuminanceAdjustment*) */
        public ?int $luminance = null,
    ) {
    }
}
