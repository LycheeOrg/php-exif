<?php

use PHPExif\Contracts\AdapterInterface;
use PHPExif\Exif;
use PHPExif\MotionPhoto\MotionPhotoLocator;
use PHPExif\Reader\Reader;
use PHPExif\Xmp\EmbeddedXmp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Corrupt files never break the reading of the EXIF data: the XMP and the
 * motion photo are read without any PHP warning, and even when warnings
 * are turned into exceptions, as frameworks such as Laravel do, the reader
 * returns the data of the adapter.
 */
class XmpRobustnessTest extends TestCase
{
    private const FIXTURES = [
        'xmp/lightroom.jpg',
        'xmp/lightroom-15.jpg',
        'xmp/extended.jpg',
        'xmp/sample.png',
        'xmp/sample.webp',
        'xmp/sample-le.tif',
        'xmp/sample-be.tif',
        'xmp/sample.avif',
        'xmp/sample.heic',
        'xmp/sample.mp4',
        'xmp/sample.mov',
        'motion_photo_v1.jpg',
        'motion_photo_ultrahdr.jpg',
    ];

    private ?string $file = null;

    protected function tearDown(): void
    {
        if ($this->file !== null) {
            @unlink($this->file);
        }
    }

    /**
     * Every fixture truncated, and with random bytes overwritten (always the
     * same ones: the generator is seeded).
     *
     * @return iterable<string, array{string}>
     */
    public static function corruptFiles(): iterable
    {
        mt_srand(20261213);
        foreach (self::FIXTURES as $fixture) {
            $bytes = (string) file_get_contents(PHPEXIF_TEST_ROOT . '/files/' . $fixture);
            foreach ([0.05, 0.3, 0.6, 0.95] as $fraction) {
                yield sprintf('%s cut at %d%%', $fixture, $fraction * 100) => [substr($bytes, 0, (int) (strlen($bytes) * $fraction))];
            }
            for ($copy = 1; $copy <= 4; $copy++) {
                $corrupt = $bytes;
                for ($byte = 0; $byte < 16; $byte++) {
                    $corrupt[mt_rand(0, strlen($corrupt) - 1)] = chr(mt_rand(0, 255));
                }
                yield sprintf('%s corrupt #%d', $fixture, $copy) => [$corrupt];
            }
        }
    }

    #[Group('xmp')]
    #[DataProvider('corruptFiles')]
    public function testNoWarning(string $bytes): void
    {
        $file = $this->file($bytes);
        $warnings = [];
        set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        });
        try {
            EmbeddedXmp::read($file);
            MotionPhotoLocator::locate($file);
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $warnings);
    }

    #[Group('xmp')]
    #[DataProvider('corruptFiles')]
    public function testExifDataSurvivesWarningsTurnedIntoExceptions(string $bytes): void
    {
        $file = $this->file($bytes);
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('getExifFromFile')->willReturn(new Exif([Exif::CAMERA => 'From EXIF', Exif::TITLE => 'Title']));

        set_error_handler(static function (int $level, string $message): never {
            throw new ErrorException($message, 0, $level);
        });
        try {
            $exif = (new Reader($adapter, true))->read($file);
        } finally {
            restore_error_handler();
        }

        $this->assertSame('From EXIF', $exif->getCamera());
        $this->assertSame('Title', $exif->getTitle());
    }

    private function file(string $bytes): string
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'phpexif-corrupt-');
        file_put_contents($this->file, $bytes);

        return $this->file;
    }
}
