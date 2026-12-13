<?php

namespace PHPExif\LightroomEdit;

/**
 * The transform (crs:Perspective*).
 *
 * A property is null when the photo does not have its setting.
 */
final readonly class Transform
{
    public function __construct(
        /** Upright mode: 0 off, 1 auto, 2 level, 3 vertical, 4 full, 5 guided (crs:PerspectiveUpright) */
        public ?int $upright = null,
        /** crs:PerspectiveVertical */
        public ?int $vertical = null,
        /** crs:PerspectiveHorizontal */
        public ?int $horizontal = null,
        /** Rotation in degrees (crs:PerspectiveRotate) */
        public ?float $rotate = null,
        /** crs:PerspectiveAspect */
        public ?int $aspect = null,
        /** Scale in percent (crs:PerspectiveScale) */
        public ?int $scale = null,
        /** crs:PerspectiveX */
        public ?float $offsetX = null,
        /** crs:PerspectiveY */
        public ?float $offsetY = null,
    ) {
    }
}
