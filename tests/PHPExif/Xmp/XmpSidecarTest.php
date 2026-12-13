<?php

use PHPExif\Xmp\XmpSidecar;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

class XmpSidecarTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/phpexif-sidecar-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
        touch($this->directory . '/photo.jpg');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->directory);
    }

    #[Group('xmp')]
    public function testCandidates(): void
    {
        $this->assertSame(
            ['/a/b/photo.jpg.xmp', '/a/b/photo.jpg.XMP', '/a/b/photo.xmp', '/a/b/photo.XMP'],
            XmpSidecar::candidates('/a/b/photo.jpg')
        );
    }

    #[Group('xmp')]
    public function testCandidatesWithoutExtension(): void
    {
        $this->assertSame(['/a/photo.xmp', '/a/photo.XMP'], XmpSidecar::candidates('/a/photo'));
    }

    #[Group('xmp')]
    public function testAnXmpFileIsNotItsOwnSidecar(): void
    {
        $this->assertSame(['/a/photo.xmp.xmp', '/a/photo.xmp.XMP', '/a/photo.XMP'], XmpSidecar::candidates('/a/photo.xmp'));
    }

    #[Group('xmp')]
    public function testFileNameWithExtensionComesFirst(): void
    {
        touch($this->directory . '/photo.xmp');
        touch($this->directory . '/photo.jpg.xmp');

        $this->assertSame($this->directory . '/photo.jpg.xmp', XmpSidecar::find($this->directory . '/photo.jpg'));
    }

    #[Group('xmp')]
    public function testStemName(): void
    {
        touch($this->directory . '/photo.xmp');

        $this->assertSame($this->directory . '/photo.xmp', XmpSidecar::find($this->directory . '/photo.jpg'));
    }

    #[Group('xmp')]
    public function testNoSidecar(): void
    {
        $this->assertNull(XmpSidecar::find($this->directory . '/photo.jpg'));
        $this->assertSame([], XmpSidecar::read($this->directory . '/photo.jpg'));
    }

    #[Group('xmp')]
    public function testRead(): void
    {
        $properties = XmpSidecar::read(PHPEXIF_TEST_ROOT . '/files/xmp/lightroom.jpg');

        $this->assertSame('Canon', $properties['tiff:Make']);
        $this->assertSame('+0.47', $properties['crs:Exposure2012']);
    }

    #[Group('xmp')]
    public function testMalformedSidecar(): void
    {
        file_put_contents($this->directory . '/photo.xmp', '<x:xmpmeta');

        $this->assertSame([], XmpSidecar::read($this->directory . '/photo.jpg'));
    }
}
