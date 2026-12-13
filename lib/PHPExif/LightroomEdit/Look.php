<?php

namespace PHPExif\LightroomEdit;

/**
 * The profile applied on top of the camera profile (crs:Look).
 */
final readonly class Look
{
    public function __construct(
        /** Name of the profile, e.g. "Adobe Color" */
        public string $name,
        /** Amount it is applied with, 1.0 for 100 % */
        public float $amount,
    ) {
    }
}
