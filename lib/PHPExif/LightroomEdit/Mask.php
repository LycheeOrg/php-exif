<?php

namespace PHPExif\LightroomEdit;

/**
 * A mask of a local correction or of a spot.
 *
 * Its shape (brush dabs, gradient positions…) is left in the settings of the
 * edit. A property is null when the mask does not have its setting.
 */
final readonly class Mask
{
    /**
     * @param list<Mask> $masks
     */
    public function __construct(
        /**
         * Kind of mask, as written (crs:What): "Mask/Image" for an AI mask
         * (subject, sky, background, people…), "Mask/Paint" for a brush,
         * "Mask/Gradient", "Mask/CircularGradient", "Mask/RangeMask"…
         */
        public ?string $type = null,
        /** Name given in the masking panel, e.g. "Background 1" (crs:MaskName) */
        public ?string $name = null,
        /** Whether the mask is used (crs:MaskActive) */
        public ?bool $active = null,
        /** Whether the mask is inverted (crs:MaskInverted) */
        public ?bool $inverted = null,
        /** How the mask combines with the previous ones: 0 adds to them, 1 subtracts from them… (crs:MaskBlendMode) */
        public ?int $blendMode = null,
        /** Kind of AI mask, a Lightroom code (crs:MaskSubType) */
        public ?string $subType = null,
        /** Part selected by an AI mask, a Lightroom code (crs:MaskSubCategoryID) */
        public ?string $subCategoryId = null,
        /** Opacity of the mask, 1.0 for 100 % (crs:MaskValue) */
        public ?float $value = null,
        /** The masks this one is made of (crs:Masks) */
        public array $masks = [],
    ) {
    }
}
