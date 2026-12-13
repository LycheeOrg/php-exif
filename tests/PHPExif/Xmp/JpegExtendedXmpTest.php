<?php

use PHPExif\Xmp\Container\BinaryFile;
use PHPExif\Xmp\Container\JpegExtendedXmp;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

class JpegExtendedXmpTest extends TestCase
{
    private const GUID = 'CD438E1CBBF4B47DF2FAE3A31F72EDC7';
    private const PACKET = '<x:xmpmeta xmlns:x="adobe:ns:meta/">extended</x:xmpmeta>';

    #[Group('xmp')]
    public function testSegmentsAreJoinedByOffset(): void
    {
        $segments = [self::segment(20), self::segment(0, 20)];

        $this->assertSame(self::PACKET, JpegExtendedXmp::assemble($segments, self::GUID));
    }

    #[Group('xmp')]
    public function testSegmentsOfOtherGuidsAndShortSegmentsAreIgnored(): void
    {
        $segments = [
            'short',
            str_repeat('F', 32) . pack('NN', 3, 0) . 'odd',
            self::segment(0),
        ];

        $this->assertSame(self::PACKET, JpegExtendedXmp::assemble($segments, self::GUID));
    }

    #[Group('xmp')]
    public function testNoSegment(): void
    {
        $this->assertNull(JpegExtendedXmp::assemble([], self::GUID));
    }

    #[Group('xmp')]
    public function testMissingSegment(): void
    {
        $this->assertNull(JpegExtendedXmp::assemble([self::segment(20)], self::GUID));
    }

    #[Group('xmp')]
    public function testTruncatedPacket(): void
    {
        $this->assertNull(JpegExtendedXmp::assemble([self::segment(0, 20)], self::GUID));
    }

    #[Group('xmp')]
    public function testSegmentsDisagreeOnTheLength(): void
    {
        $other = self::GUID . pack('NN', strlen(self::PACKET) + 1, 20) . substr(self::PACKET, 20);

        $this->assertNull(JpegExtendedXmp::assemble([self::segment(0, 20), $other], self::GUID));
    }

    #[Group('xmp')]
    public function testOverlappingSegments(): void
    {
        $this->assertNull(JpegExtendedXmp::assemble([self::segment(0), self::segment(0)], self::GUID));
    }

    #[Group('xmp')]
    public function testTooLarge(): void
    {
        $segment = self::GUID . pack('NN', BinaryFile::MAX_READ + 1, 0) . 'x';

        $this->assertNull(JpegExtendedXmp::assemble([$segment], self::GUID));
    }

    private static function segment(int $offset, ?int $length = null): string
    {
        return self::GUID . pack('NN', strlen(self::PACKET), $offset) . substr(self::PACKET, $offset, $length);
    }
}
