<?php

namespace PHPExif\LightroomEdit;

/**
 * The HSL / Color Mixer adjustments, by colour.
 *
 * A property is null when the photo does not have its setting.
 */
final readonly class Hsl
{
    public function __construct(
        public ?HslAdjustment $red = null,
        public ?HslAdjustment $orange = null,
        public ?HslAdjustment $yellow = null,
        public ?HslAdjustment $green = null,
        public ?HslAdjustment $aqua = null,
        public ?HslAdjustment $blue = null,
        public ?HslAdjustment $purple = null,
        public ?HslAdjustment $magenta = null,
    ) {
    }
}
