<?php

namespace PHPExif\LightroomEdit;

/**
 * The B&W mixer (crs:GrayMixer*), by colour, used when the photo is converted to black & white.
 *
 * A property is null when the photo does not have its setting.
 */
final readonly class GrayMixer
{
    public function __construct(
        /** Red, -100 to 100 (crs:GrayMixerRed) */
        public ?int $red = null,
        /** Orange, -100 to 100 (crs:GrayMixerOrange) */
        public ?int $orange = null,
        /** Yellow, -100 to 100 (crs:GrayMixerYellow) */
        public ?int $yellow = null,
        /** Green, -100 to 100 (crs:GrayMixerGreen) */
        public ?int $green = null,
        /** Aqua, -100 to 100 (crs:GrayMixerAqua) */
        public ?int $aqua = null,
        /** Blue, -100 to 100 (crs:GrayMixerBlue) */
        public ?int $blue = null,
        /** Purple, -100 to 100 (crs:GrayMixerPurple) */
        public ?int $purple = null,
        /** Magenta, -100 to 100 (crs:GrayMixerMagenta) */
        public ?int $magenta = null,
    ) {
    }
}
