<?php

namespace PHPExif\LightroomEdit;

/**
 * The noise reduction.
 *
 * A property is null when the photo does not have its setting.
 */
final readonly class NoiseReduction
{
    public function __construct(
        /** Luminance noise reduction (crs:LuminanceSmoothing) */
        public ?int $luminance = null,
        /** crs:LuminanceNoiseReductionDetail */
        public ?int $luminanceDetail = null,
        /** crs:LuminanceNoiseReductionContrast */
        public ?int $luminanceContrast = null,
        /** Color noise reduction (crs:ColorNoiseReduction) */
        public ?int $color = null,
        /** crs:ColorNoiseReductionDetail */
        public ?int $colorDetail = null,
        /** crs:ColorNoiseReductionSmoothness */
        public ?int $colorSmoothness = null,
    ) {
    }
}
