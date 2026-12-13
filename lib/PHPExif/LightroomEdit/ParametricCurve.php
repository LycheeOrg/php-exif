<?php

namespace PHPExif\LightroomEdit;

/**
 * The parametric tone curve (crs:Parametric*).
 *
 * A property is null when the photo does not have its setting.
 */
final readonly class ParametricCurve
{
    public function __construct(
        /** Shadows, -100 to 100 (crs:ParametricShadows) */
        public ?int $shadows = null,
        /** Darks, -100 to 100 (crs:ParametricDarks) */
        public ?int $darks = null,
        /** Lights, -100 to 100 (crs:ParametricLights) */
        public ?int $lights = null,
        /** Highlights, -100 to 100 (crs:ParametricHighlights) */
        public ?int $highlights = null,
        /** Split between shadows and darks (crs:ParametricShadowSplit) */
        public ?int $shadowSplit = null,
        /** Split between darks and lights (crs:ParametricMidtoneSplit) */
        public ?int $midtoneSplit = null,
        /** Split between lights and highlights (crs:ParametricHighlightSplit) */
        public ?int $highlightSplit = null,
    ) {
    }
}
