<?php

namespace PHPExif\LightroomEdit;

/**
 * The color grading (split toning before Lightroom 10): hue (0 to 359),
 * saturation and luminance of the shadows, midtones, highlights and of the
 * whole image, plus blending and balance.
 *
 * A property is null when the photo does not have its setting.
 */
final readonly class ColorGrading
{
    public function __construct(
        /** crs:SplitToningShadowHue */
        public ?int $shadowHue = null,
        /** crs:SplitToningShadowSaturation */
        public ?int $shadowSaturation = null,
        /** crs:ColorGradeShadowLum */
        public ?int $shadowLuminance = null,
        /** crs:ColorGradeMidtoneHue */
        public ?int $midtoneHue = null,
        /** crs:ColorGradeMidtoneSat */
        public ?int $midtoneSaturation = null,
        /** crs:ColorGradeMidtoneLum */
        public ?int $midtoneLuminance = null,
        /** crs:SplitToningHighlightHue */
        public ?int $highlightHue = null,
        /** crs:SplitToningHighlightSaturation */
        public ?int $highlightSaturation = null,
        /** crs:ColorGradeHighlightLum */
        public ?int $highlightLuminance = null,
        /** crs:ColorGradeGlobalHue */
        public ?int $globalHue = null,
        /** crs:ColorGradeGlobalSat */
        public ?int $globalSaturation = null,
        /** crs:ColorGradeGlobalLum */
        public ?int $globalLuminance = null,
        /** crs:ColorGradeBlending */
        public ?int $blending = null,
        /** crs:SplitToningBalance */
        public ?int $balance = null,
    ) {
    }
}
