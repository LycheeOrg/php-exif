<?php

use PHPExif\Xmp\Container\Isobmff;
use PHPExif\Xmp\Container\Png;
use PHPExif\Xmp\Container\Webp;
use PHPExif\Xmp\EmbeddedXmp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Finds the XMP packet in each container format, and yields nothing,
 * without failing, for files that are corrupt or have no XMP.
 */
class EmbeddedXmpTest extends TestCase
{
    private const XMP = '<x:xmpmeta xmlns:x="adobe:ns:meta/"><rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">' .
        '<rdf:Description xmlns:xmp="http://ns.adobe.com/xap/1.0/" xmp:Rating="5"/></rdf:RDF></x:xmpmeta>';
    private const XMP_UUID = "\xBE\x7A\xCF\xCB\x97\xA9\x42\xE8\x9C\x71\x99\x94\x91\xE3\xAF\xAC";

    /**
     * @var list<string> temporary files to delete
     */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function samples(): array
    {
        return [
            'png' => ['sample.png'],
            'webp' => ['sample.webp'],
            'tiff little-endian' => ['sample-le.tif'],
            'tiff big-endian' => ['sample-be.tif'],
            'avif' => ['sample.avif'],
            'heic' => ['sample.heic'],
            'mp4' => ['sample.mp4'],
            'quicktime' => ['sample.mov'],
        ];
    }

    #[Group('xmp')]
    #[DataProvider('samples')]
    public function testEveryContainer(string $file): void
    {
        $properties = EmbeddedXmp::read(PHPEXIF_TEST_ROOT . '/files/xmp/' . $file);

        $this->assertCount(17, $properties);
        $this->assertSame(['x-default' => 'Steppe at dusk', 'fr-FR' => 'Steppe au crépuscule'], $properties['dc:title']);
        $this->assertSame(['Mongolia', 'Хужирт'], $properties['dc:subject']);
        $this->assertSame('+0.50', $properties['crs:Exposure2012']);
    }

    #[Group('xmp')]
    public function testLightroomJpeg(): void
    {
        $properties = EmbeddedXmp::read(PHPEXIF_TEST_ROOT . '/files/xmp/lightroom.jpg');

        $this->assertCount(147, $properties);
        $this->assertSame('2', $properties['xmp:Rating']);
        $this->assertSame('+0.47', $properties['crs:Exposure2012']);
    }

    #[Group('xmp')]
    public function testCurrentLightroomJpeg(): void
    {
        $properties = EmbeddedXmp::read(PHPEXIF_TEST_ROOT . '/files/xmp/lightroom-15.jpg');

        $this->assertCount(157, $properties);
        $this->assertSame('15.4', $properties['crs:ProcessVersion']);
        $this->assertSame(['x-default' => 'Lychee Example'], $properties['dc:rights']);
    }

    #[Group('xmp')]
    public function testJpegExtendedXmpIsMerged(): void
    {
        $properties = EmbeddedXmp::read(PHPEXIF_TEST_ROOT . '/files/xmp/extended.jpg');

        $this->assertSame('D8C6486A74D2DC3577F893B0F9429065', $properties['xmpNote:HasExtendedXMP']);
        $this->assertSame('+0.50', $properties['crs:Exposure2012']);
        $this->assertCount(600, $properties['crs:RetouchInfo']);
        $this->assertStringStartsWith('centerX = 0.000000, centerY = 1.000000', $properties['crs:RetouchInfo'][0]);
    }

    #[Group('xmp')]
    public function testJpegExtendedXmpOfAnotherGuidIsIgnored(): void
    {
        $main = str_replace(
            'xmp:Rating="5"',
            'xmp:Rating="5" xmlns:xmpNote="http://ns.adobe.com/xmp/note/" xmpNote:HasExtendedXMP="' . str_repeat('A', 32) . '"',
            self::XMP
        );
        $extended = str_replace('xmp:Rating="5"', 'xmp:Label="Red"', self::XMP);
        $file = $this->file("\xFF\xD8" .
            self::jpegSegment("http://ns.adobe.com/xap/1.0/\x00" . $main) .
            self::jpegSegment("http://ns.adobe.com/xmp/extension/\x00" . str_repeat('B', 32) .
                pack('NN', strlen($extended), 0) . $extended) .
            "\xFF\xDA\x00\x08\x01\x01\x00\x00\x3F\x00\x12\xFF\xD9");

        $properties = EmbeddedXmp::read($file);

        $this->assertSame('5', $properties['xmp:Rating']);
        $this->assertArrayNotHasKey('xmp:Label', $properties);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function withoutXmp(): array
    {
        return [
            'jpeg' => ['empty.jpg'],
            'png' => ['1945c1.png'],
            'avif' => ['fox.profile0.10bpc.yuv420.avif'],
            'quicktime' => ['IMG_3824.MOV'],
        ];
    }

    #[Group('xmp')]
    #[DataProvider('withoutXmp')]
    public function testFilesWithoutXmp(string $file): void
    {
        $this->assertSame([], EmbeddedXmp::read(PHPEXIF_TEST_ROOT . '/files/' . $file));
    }

    #[Group('xmp')]
    public function testMissingFile(): void
    {
        $this->assertSame([], EmbeddedXmp::read(PHPEXIF_TEST_ROOT . '/files/does-not-exist.jpg'));
    }

    #[Group('xmp')]
    public function testUnknownFormat(): void
    {
        $this->assertSame([], EmbeddedXmp::read($this->file('GIF89a' . self::XMP)));
    }

    #[Group('xmp')]
    public function testEmptyFile(): void
    {
        $this->assertSame([], EmbeddedXmp::read($this->file('')));
    }

    #[Group('xmp')]
    public function testPngCompressedText(): void
    {
        $file = $this->file(self::png(self::pngChunk('iTXt', "XML:com.adobe.xmp\x00\x01\x00\x00\x00" . gzcompress(self::XMP))));

        $this->assertSame(['xmp:Rating' => '5'], EmbeddedXmp::read($file));
    }

    #[Group('xmp')]
    public function testPngOtherTextIsSkipped(): void
    {
        $file = $this->file(self::png(
            self::pngChunk('iTXt', "Comment\x00\x00\x00\x00\x00hello") .
            self::pngChunk('iTXt', "XML:com.adobe.xmp\x00\x00\x00\x00\x00" . self::XMP)
        ));

        $this->assertSame(['xmp:Rating' => '5'], EmbeddedXmp::read($file));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function corruptPng(): array
    {
        return [
            'xmp after IEND' => [
                self::pngChunk('IEND', '') . self::pngChunk('iTXt', "XML:com.adobe.xmp\x00\x00\x00\x00\x00" . self::XMP),
            ],
            'chunk beyond the file' => ["\x7F\xFF\xFF\xFFiTXtXML:com.adobe.xmp\x00"],
            'corrupt compressed text' => [self::pngChunk('iTXt', "XML:com.adobe.xmp\x00\x01\x00\x00\x00not zlib")],
            'unknown compression' => [self::pngChunk('iTXt', "XML:com.adobe.xmp\x00\x01\x07\x00\x00" . gzcompress(self::XMP))],
            'unterminated header' => [self::pngChunk('iTXt', "XML:com.adobe.xmp\x00\x00\x00en")],
        ];
    }

    #[Group('xmp')]
    #[DataProvider('corruptPng')]
    public function testCorruptPng(string $chunks): void
    {
        $this->assertSame([], EmbeddedXmp::read($this->file(self::png($chunks))));
    }

    #[Group('xmp')]
    public function testWebpChunksArePadded(): void
    {
        $file = $this->file(self::webp(self::webpChunk('ICCP', 'odd') . self::webpChunk('XMP ', self::XMP)));

        $this->assertSame(['xmp:Rating' => '5'], EmbeddedXmp::read($file));
    }

    #[Group('xmp')]
    public function testCorruptWebp(): void
    {
        $file = $this->file(self::webp('XMP ' . pack('V', 1 << 30) . self::XMP));

        $this->assertSame([], EmbeddedXmp::read($file));
    }

    #[Group('xmp')]
    public function testWebpTrailingDataIsNotAChunk(): void
    {
        $file = $this->file(self::webp(self::webpChunk('VP8 ', 'data')) . self::webpChunk('XMP ', self::XMP));

        $this->assertSame([], EmbeddedXmp::read($file));
    }

    #[Group('xmp')]
    public function testWebpChunkBeyondTheRiffSize(): void
    {
        $webp = self::webp(self::webpChunk('XMP ', self::XMP));
        $file = $this->file(substr_replace($webp, pack('V', 4 + 8 + 10), 4, 4));

        $this->assertSame([], EmbeddedXmp::read($file));
    }

    #[Group('xmp')]
    public function testWebpWithoutXmp(): void
    {
        $this->assertSame([], EmbeddedXmp::read($this->file(self::webp(self::webpChunk('VP8 ', 'data')))));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function corruptTiff(): array
    {
        return [
            'directory beyond the file' => ["II*\x00" . pack('V', 1 << 20)],
            'entries beyond the file' => ["II*\x00" . pack('V', 8) . pack('v', 200)],
            'xmp beyond the file' => ["II*\x00" . pack('V', 8) . pack('v', 1) . pack('vvVV', 700, 7, 1 << 20, 26)],
            'xmp of a numeric type' => ["II*\x00" . pack('V', 8) . pack('v', 1) . pack('vvVV', 700, 3, 4, 26)],
            'too many entries' => ["II*\x00" . pack('V', 8) . pack('v', 60000)],
            'no xmp tag' => ["II*\x00" . pack('V', 8) . pack('v', 1) . pack('vvVV', 256, 3, 1, 16) . pack('V', 0)],
        ];
    }

    #[Group('xmp')]
    #[DataProvider('corruptTiff')]
    public function testCorruptTiff(string $bytes): void
    {
        $this->assertSame([], EmbeddedXmp::read($this->file($bytes)));
    }

    #[Group('xmp')]
    public function testHeifItemInIdat(): void
    {
        $this->assertSame(['xmp:Rating' => '5'], EmbeddedXmp::read($this->file(self::heif(1, 0))));
    }

    #[Group('xmp')]
    public function testHeifItemInfoVersion1AndLargeOffsets(): void
    {
        // infe version 1: no item type, the content type follows the item name.
        $infe = self::box('infe', "\x01\x00\x00\x00" . pack('n', 3) . pack('n', 0) . "\x00application/rdf+xml\x00");
        $prefix = self::box('ftyp', 'heicmif1');
        // iloc version 0, 8-byte offsets and lengths, 8-byte base offset.
        $ilocSize = 8 + 4 + 2 + 2 + 2 + 2 + 8 + 2 + 8 + 8;
        $metaSize = 8 + 4 + strlen(self::box('iinf', "\x00\x00\x00\x00" . pack('n', 1) . $infe)) + $ilocSize;
        $xmpOffset = strlen($prefix) + $metaSize;
        $iloc = "\x00\x00\x00\x00\x88\x80" . pack('n', 1) .
            pack('n', 3) . pack('n', 0) . pack('J', $xmpOffset - 1) .
            pack('n', 1) . pack('J', 1) . pack('J', strlen(self::XMP));
        $file = $prefix . self::box('meta', "\x00\x00\x00\x00" .
            self::box('iinf', "\x00\x00\x00\x00" . pack('n', 1) . $infe) . self::box('iloc', $iloc)) . self::XMP;

        $this->assertSame(['xmp:Rating' => '5'], EmbeddedXmp::read($this->file($file)));
    }

    #[Group('xmp')]
    public function testPngWithoutEnd(): void
    {
        $this->assertSame([], EmbeddedXmp::read($this->file(self::png(self::pngChunk('tEXt', "Title\x00x")))));
    }

    #[Group('xmp')]
    public function testPngChunkLimit(): void
    {
        // The header chunk and the XMP chunk count among the chunks.
        $file = fn (int $chunks): string => $this->file(self::png(
            str_repeat(self::pngChunk('tEXt', ''), $chunks) .
            self::pngChunk('iTXt', "XML:com.adobe.xmp\x00\x00\x00\x00\x00" . self::XMP)
        ));

        $this->assertSame(['xmp:Rating' => '5'], EmbeddedXmp::read($file(Png::MAX_CHUNKS - 2)));
        $this->assertSame([], EmbeddedXmp::read($file(Png::MAX_CHUNKS - 1)));
    }

    #[Group('xmp')]
    public function testWebpChunkLimit(): void
    {
        $file = fn (int $chunks): string => $this->file(self::webp(
            str_repeat(self::webpChunk('JUNK', ''), $chunks) . self::webpChunk('XMP ', self::XMP)
        ));

        $this->assertSame(['xmp:Rating' => '5'], EmbeddedXmp::read($file(Webp::MAX_CHUNKS - 1)));
        $this->assertSame([], EmbeddedXmp::read($file(Webp::MAX_CHUNKS)));
    }

    #[Group('xmp')]
    public function testHeifItemsBeforeTheXmpItemAreSkipped(): void
    {
        // 4-byte offsets and lengths; other items have 3 extents each.
        $decoys = str_repeat(pack('n', 1) . pack('n', 0) . pack('n', 3) . str_repeat(pack('NN', 0, 1), 3), 100);
        $iloc = static fn (int $offset): string => "\x00\x00\x00\x00\x44\x00" . pack('n', 101) . $decoys .
            pack('n', 7) . pack('n', 0) . pack('n', 1) . pack('NN', $offset, strlen(self::XMP));
        $offset = strlen(self::heifWithIloc($iloc(0)));

        $this->assertSame(['xmp:Rating' => '5'], EmbeddedXmp::read($this->file(self::heifWithIloc($iloc($offset)) . self::XMP)));
    }

    #[Group('xmp')]
    public function testHeifItemsWithManyEmptyExtentsAreSkippedQuickly(): void
    {
        // 2,000 items of 65,535 extents of 0 bytes each: a 12 KB file that took
        // seconds to read when the extents were walked one by one.
        $decoys = str_repeat(pack('n', 1) . pack('n', 0) . pack('n', 65535), 2000);
        $file = $this->file(self::heifWithIloc("\x00\x00\x00\x00\x00\x00" . pack('n', 2001) . $decoys .
            pack('n', 7) . pack('n', 0) . pack('n', 1)));

        $start = microtime(true);
        // An extent of 0 bytes is not a valid location for the XMP item itself.
        $this->assertSame([], EmbeddedXmp::read($file));
        $this->assertLessThan(1.0, microtime(true) - $start);
    }

    #[Group('xmp')]
    public function testHeifXmpItemWithTooManyExtents(): void
    {
        $extents = str_repeat(pack('NN', 0, 1), Isobmff::MAX_EXTENTS + 1);
        $file = self::heifWithIloc("\x00\x00\x00\x00\x44\x00" . pack('n', 1) .
            pack('n', 7) . pack('n', 0) . pack('n', Isobmff::MAX_EXTENTS + 1) . $extents);

        $this->assertSame([], EmbeddedXmp::read($this->file($file)));
    }

    #[Group('xmp')]
    public function testHeifInvalidFieldSize(): void
    {
        // Offsets of 2 bytes: not a size iloc allows.
        $file = self::heifWithIloc("\x00\x00\x00\x00\x24\x00" . pack('n', 1) .
            pack('n', 7) . pack('n', 0) . pack('n', 1) . pack('n', 0) . pack('N', strlen(self::XMP)));

        $this->assertSame([], EmbeddedXmp::read($this->file($file)));
    }

    #[Group('xmp')]
    public function testHeifItemInAnotherFile(): void
    {
        $this->assertSame([], EmbeddedXmp::read($this->file(self::heif(1, 1))));
    }

    #[Group('xmp')]
    public function testHeifItemWithUnsupportedConstruction(): void
    {
        $this->assertSame([], EmbeddedXmp::read($this->file(self::heif(2, 0))));
    }

    #[Group('xmp')]
    public function testHeifItemOutsideItsData(): void
    {
        $this->assertSame([], EmbeddedXmp::read($this->file(self::heif(1, 0, 10))));
    }

    #[Group('xmp')]
    public function testHeifWithoutXmpItem(): void
    {
        $file = self::box('ftyp', 'heic') . self::box('meta', "\x00\x00\x00\x00" .
            self::box('iinf', "\x00\x00\x00\x00" . pack('n', 1) . self::infe(2, 1, 'hvc1')) .
            self::box('iloc', "\x00\x00\x00\x00\x44\x00" . pack('n', 0)));

        $this->assertSame([], EmbeddedXmp::read($this->file($file)));
    }

    #[Group('xmp')]
    public function testMp4LargeSizeBox(): void
    {
        $payload = self::XMP_UUID . self::XMP;
        $file = self::box('ftyp', 'isom') . pack('N', 1) . 'uuid' . pack('J', 16 + strlen($payload)) . $payload;

        $this->assertSame(['xmp:Rating' => '5'], EmbeddedXmp::read($this->file($file)));
    }

    #[Group('xmp')]
    public function testXmpUuidBoxInMovie(): void
    {
        $file = self::box('ftyp', 'qt  ') . self::box('moov', self::box('uuid', self::XMP_UUID . self::XMP));

        $this->assertSame(['xmp:Rating' => '5'], EmbeddedXmp::read($this->file($file)));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function quickTimeFirstBoxes(): array
    {
        return [
            'moov' => [''],
            'wide' => [self::box('wide', '')],
            'mdat' => [self::box('mdat', 'frames')],
        ];
    }

    #[Group('xmp')]
    #[DataProvider('quickTimeFirstBoxes')]
    public function testQuickTimeWithoutFileType(string $before): void
    {
        $file = $before . self::box('moov', self::box('udta', self::box('XMP_', self::XMP)));

        $this->assertSame(['xmp:Rating' => '5'], EmbeddedXmp::read($this->file($file)));
    }

    #[Group('xmp')]
    public function testLastBoxRunningToTheEnd(): void
    {
        $file = self::box('ftyp', 'isom') . pack('N', 0) . 'uuid' . self::XMP_UUID . self::XMP;

        $this->assertSame(['xmp:Rating' => '5'], EmbeddedXmp::read($this->file($file)));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function corruptIsobmff(): array
    {
        return [
            'box smaller than its header' => [self::box('ftyp', 'isom') . pack('N', 4) . 'uuid'],
            'box beyond the file' => [self::box('ftyp', 'isom') . pack('N', 1 << 20) . 'uuid' . self::XMP_UUID],
            'other uuid' => [self::box('ftyp', 'isom') . self::box('uuid', str_repeat("\x00", 16) . self::XMP)],
            'meta without iloc' => [self::box('ftyp', 'heic') . self::box('meta', "\x00\x00\x00\x00" . self::box('iinf', ''))],
            'truncated item info' => [
                self::box('ftyp', 'heic') . self::box('meta', "\x00\x00\x00\x00" .
                    self::box('iinf', "\x00\x00\x00\x00" . pack('n', 1) . pack('N', 4) . 'infe') . self::box('iloc', '')),
            ],
        ];
    }

    #[Group('xmp')]
    #[DataProvider('corruptIsobmff')]
    public function testCorruptIsobmff(string $bytes): void
    {
        $this->assertSame([], EmbeddedXmp::read($this->file($bytes)));
    }

    private function file(string $bytes): string
    {
        $file = tempnam(sys_get_temp_dir(), 'phpexif-xmp-');
        file_put_contents($file, $bytes);
        $this->files[] = $file;

        return $file;
    }

    private static function jpegSegment(string $payload): string
    {
        return "\xFF\xE1" . pack('n', strlen($payload) + 2) . $payload;
    }

    private static function png(string $chunks): string
    {
        return "\x89PNG\r\n\x1A\n" . self::pngChunk('IHDR', str_repeat("\x00", 13)) . $chunks;
    }

    private static function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }

    private static function webp(string $chunks): string
    {
        return 'RIFF' . pack('V', 4 + strlen($chunks)) . 'WEBP' . $chunks;
    }

    private static function webpChunk(string $type, string $data): string
    {
        return $type . pack('V', strlen($data)) . $data . (strlen($data) % 2 === 1 ? "\x00" : '');
    }

    private static function box(string $type, string $payload): string
    {
        return pack('N', 8 + strlen($payload)) . $type . $payload;
    }

    private static function infe(int $version, int $item, string $type, string $contentType = ''): string
    {
        $mime = $type === 'mime' ? "\x00" . $contentType . "\x00" : "\x00";

        return self::box('infe', chr($version) . "\x00\x00\x00" . pack('n', $item) . pack('n', 0) . $type . $mime);
    }

    /**
     * A HEIF whose only item is the XMP, item 7, located by the given `iloc` payload.
     */
    private static function heifWithIloc(string $iloc): string
    {
        $iinf = "\x00\x00\x00\x00" . pack('n', 1) . self::infe(2, 7, 'mime', 'application/rdf+xml');

        return self::box('ftyp', 'heicmif1') . self::box('meta', "\x00\x00\x00\x00" .
            self::box('iinf', $iinf) . self::box('iloc', $iloc));
    }

    /**
     * A HEIF whose XMP item is stored in the `idat` box (iloc version 1).
     *
     * @param int $method         construction method of the item
     * @param int $dataReference  data reference index: 0 for this file
     * @param int $offset         offset of the item in `idat`
     */
    private static function heif(int $method, int $dataReference, int $offset = 0): string
    {
        $iinf = "\x00\x00\x00\x00" . pack('n', 2) .
            self::infe(2, 1, 'hvc1') .
            self::infe(2, 7, 'mime', 'application/rdf+xml');
        $iloc = "\x01\x00\x00\x00\x44\x00" . pack('n', 1) .
            pack('n', 7) . pack('n', $method) . pack('n', $dataReference) .
            pack('n', 1) . pack('N', $offset) . pack('N', strlen(self::XMP));

        return self::box('ftyp', 'heicmif1') . self::box('meta', "\x00\x00\x00\x00" .
            self::box('iinf', $iinf) . self::box('iloc', $iloc) . self::box('idat', self::XMP));
    }
}
