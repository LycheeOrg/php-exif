<?php

namespace PHPExif\LightroomEdit;

/**
 * A correction applied to a part of the photo: what it changes, and the
 * masks that select where.
 *
 * The values are as Lightroom writes them. A property is null when the
 * correction does not have its setting.
 */
final readonly class LocalCorrection
{
    /**
     * @param list<Mask> $masks
     */
    public function __construct(
        /** Name given in the masking panel, e.g. "Darken Background" (crs:CorrectionName) */
        public ?string $name = null,
        /** Whether the correction is applied (crs:CorrectionActive) */
        public ?bool $active = null,
        /** Strength of the correction, 1.0 for 100 % (crs:CorrectionAmount) */
        public ?float $amount = null,
        /** Exposure in EV (crs:LocalExposure2012) */
        public ?float $exposure = null,
        /** crs:LocalContrast2012 */
        public ?float $contrast = null,
        /** crs:LocalHighlights2012 */
        public ?float $highlights = null,
        /** crs:LocalShadows2012 */
        public ?float $shadows = null,
        /** crs:LocalWhites2012 */
        public ?float $whites = null,
        /** crs:LocalBlacks2012 */
        public ?float $blacks = null,
        /** crs:LocalClarity2012 */
        public ?float $clarity = null,
        /** crs:LocalDehaze */
        public ?float $dehaze = null,
        /** crs:LocalTexture */
        public ?float $texture = null,
        /** crs:LocalSaturation */
        public ?float $saturation = null,
        /** crs:LocalHue */
        public ?float $hue = null,
        /** crs:LocalSharpness */
        public ?float $sharpness = null,
        /** Noise reduction (crs:LocalLuminanceNoise) */
        public ?float $noise = null,
        /** Moiré reduction (crs:LocalMoire) */
        public ?float $moire = null,
        /** crs:LocalDefringe */
        public ?float $defringe = null,
        /** crs:LocalTemperature */
        public ?float $temperature = null,
        /** crs:LocalTint */
        public ?float $tint = null,
        /** Hue of the colour tint applied (crs:LocalToningHue) */
        public ?float $toningHue = null,
        /** Saturation of the colour tint applied (crs:LocalToningSaturation) */
        public ?float $toningSaturation = null,
        /** The masks that select where the correction applies (crs:CorrectionMasks) */
        public array $masks = [],
    ) {
    }
}
