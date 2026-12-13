<?php

namespace PHPExif\LightroomEdit;

/**
 * The point tone curves, by channel (crs:ToneCurvePV2012, …Red, …Green, …Blue).
 *
 * A property is null when the photo does not have its setting.
 */
final readonly class ToneCurves
{
    /**
     * @param list<ToneCurvePoint>|null $master
     * @param list<ToneCurvePoint>|null $red
     * @param list<ToneCurvePoint>|null $green
     * @param list<ToneCurvePoint>|null $blue
     */
    public function __construct(
        /** Curve of the three channels together (crs:ToneCurvePV2012) */
        public ?array $master = null,
        /** Curve of the red channel (crs:ToneCurvePV2012Red) */
        public ?array $red = null,
        /** Curve of the green channel (crs:ToneCurvePV2012Green) */
        public ?array $green = null,
        /** Curve of the blue channel (crs:ToneCurvePV2012Blue) */
        public ?array $blue = null,
    ) {
    }
}
