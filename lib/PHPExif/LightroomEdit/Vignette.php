<?php

namespace PHPExif\LightroomEdit;

/**
 * The post-crop vignette (crs:PostCropVignette*).
 *
 * A property is null when the photo does not have its setting.
 */
final readonly class Vignette
{
    public function __construct(
        /** crs:PostCropVignetteAmount */
        public ?int $amount = null,
        /** crs:PostCropVignetteMidpoint */
        public ?int $midpoint = null,
        /** crs:PostCropVignetteFeather */
        public ?int $feather = null,
        /** crs:PostCropVignetteRoundness */
        public ?int $roundness = null,
        /** crs:PostCropVignetteStyle */
        public ?int $style = null,
        /** crs:PostCropVignetteHighlightContrast */
        public ?int $highlightContrast = null,
    ) {
    }
}
