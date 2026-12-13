<?php

namespace PHPExif\LightroomEdit;

/**
 * A point of a point tone curve.
 */
final readonly class ToneCurvePoint
{
    public function __construct(
        /** Input level, 0 to 255 */
        public int $input,
        /** Output level, 0 to 255 */
        public int $output,
    ) {
    }
}
