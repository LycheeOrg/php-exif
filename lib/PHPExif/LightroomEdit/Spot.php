<?php

namespace PHPExif\LightroomEdit;

/**
 * A spot of the spot removal tool.
 *
 * A property is null when the spot does not have its setting. Lightroom 4
 * to 7 give the position of the spot (crs:RetouchInfo); later versions give
 * it by its masks (crs:RetouchAreas).
 */
final readonly class Spot
{
    /**
     * @param list<Mask> $masks
     */
    public function __construct(
        /** "heal" or "clone" (crs:SpotType) */
        public ?string $type = null,
        /** How the source was chosen, e.g. "sourceAutoComputed" or "sourceSetExplicitly" */
        public ?string $sourceState = null,
        /** crs:Opacity, Lightroom 8 and later */
        public ?float $opacity = null,
        /** crs:Feather, Lightroom 8 and later */
        public ?float $feather = null,
        /** Horizontal position of the centre, as a fraction of the width, Lightroom 4 to 7 */
        public ?float $centerX = null,
        /** Vertical position of the centre, as a fraction of the height, Lightroom 4 to 7 */
        public ?float $centerY = null,
        /** Radius, Lightroom 4 to 7 */
        public ?float $radius = null,
        /** Horizontal position of the source, Lightroom 4 to 7 */
        public ?float $sourceX = null,
        /** Vertical position of the source, Lightroom 4 to 7 */
        public ?float $sourceY = null,
        /** The masks of the spot, Lightroom 8 and later (crs:Masks) */
        public array $masks = [],
    ) {
    }
}
