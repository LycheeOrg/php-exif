<?php

namespace PHPExif\LightroomEdit;

/**
 * The local adjustments of a photo: corrections applied to a part of it
 * (masks, brushes, gradients) and spot removal.
 *
 * A list is empty when the photo has none of its kind.
 */
final readonly class LocalAdjustments
{
    /**
     * @param list<LocalCorrection> $maskGroups
     * @param list<LocalCorrection> $brushes
     * @param list<LocalCorrection> $linearGradients
     * @param list<LocalCorrection> $radialGradients
     * @param list<Spot> $spots
     */
    public function __construct(
        /** Corrections of the masking panel, Lightroom 11 and later (crs:MaskGroupBasedCorrections) */
        public array $maskGroups = [],
        /** Brush corrections (crs:PaintBasedCorrections) */
        public array $brushes = [],
        /** Linear gradients (crs:GradientBasedCorrections) */
        public array $linearGradients = [],
        /** Radial gradients (crs:CircularGradientBasedCorrections) */
        public array $radialGradients = [],
        /** Spot removal: crs:RetouchAreas (Lightroom 8 and later), then crs:RetouchInfo (Lightroom 4 to 7) */
        public array $spots = [],
    ) {
    }
}
