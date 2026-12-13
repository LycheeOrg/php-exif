<?php

use PHPExif\Adapter\AbstractAdapter;
use PHPExif\Adapter\Exiftool;
use PHPExif\Adapter\FFprobe;
use PHPExif\Adapter\ImageMagick;
use PHPExif\Adapter\Native;
use PHPExif\Contracts\AdapterInterface;
use PHPExif\Enum\ReaderType;
use PHPExif\Exif;
use PHPExif\MotionPhoto\MotionPhotoLocator;
use PHPExif\Reader\PhpExifReaderException;
use PHPExif\Reader\Reader;
use PHPExif\Xmp\EmbeddedXmp;
use PHPExif\Xmp\XmpReader;
use PHPExif\Xmp\XmpSidecar;
use Psr\Log\AbstractLogger;
use Psr\Log\LogLevel;
use Psr\Log\NullLogger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The errors the reader, its adapters and the XMP and motion photo readers
 * recover from are given to the logger, instead of being lost.
 */
class ErrorLoggingTest extends TestCase
{
    private const FILES = PHPEXIF_TEST_ROOT . '/files/';
    private const BROKEN = ErrorLoggingTestBrokenStream::PROTOCOL . '://photo.jpg';

    private ErrorLoggingTestLogger $logger;

    /**
     * @var list<string> temporary files to delete
     */
    private array $files = [];

    protected function setUp(): void
    {
        $this->logger = new ErrorLoggingTestLogger();
        stream_wrapper_register(ErrorLoggingTestBrokenStream::PROTOCOL, ErrorLoggingTestBrokenStream::class);
    }

    protected function tearDown(): void
    {
        stream_wrapper_unregister(ErrorLoggingTestBrokenStream::PROTOCOL);
        foreach ($this->files as $file) {
            @unlink($file);
        }
    }

    /**
     * @return array<string, array{ReaderType}>
     */
    public static function readerTypes(): array
    {
        return [
            'native' => [ReaderType::NATIVE],
            'exiftool' => [ReaderType::EXIFTOOL],
            'ffprobe' => [ReaderType::FFPROBE],
            'imagick' => [ReaderType::IMAGICK],
        ];
    }

    #[Group('logger')]
    #[DataProvider('readerTypes')]
    public function testFactoryGivesTheLoggerToTheAdapter(ReaderType $type): void
    {
        $reader = Reader::factory($type, logger: $this->logger);
        /** @var AbstractAdapter $adapter */
        $adapter = (new ReflectionProperty(Reader::class, 'adapter'))->getValue($reader);

        $this->assertSame($this->logger, $adapter->getLogger());
    }

    #[Group('logger')]
    public function testAdapterLogsNothingByDefault(): void
    {
        $this->assertInstanceOf(NullLogger::class, (new Native())->getLogger());
    }

    #[Group('logger')]
    public function testReaderWithoutLoggerKeepsTheLoggerOfTheAdapter(): void
    {
        $adapter = new Native();
        $adapter->setLogger($this->logger);

        new Reader($adapter);

        $this->assertSame($this->logger, $adapter->getLogger());
    }

    #[Group('logger')]
    public function testAdapterTakesTheLoggerAsAnOption(): void
    {
        $this->assertSame($this->logger, (new Native(['logger' => $this->logger]))->getLogger());
    }

    /**
     * A step of the reader fails when an error escapes the motion photo or
     * XMP reader: here, the logger they report the unreadable file to throws.
     */
    #[Group('logger')]
    public function testFailingMotionPhotoIsLogged(): void
    {
        $logger = new ErrorLoggingTestFailingLogger(failingCall: 1);

        $exif = (new Reader($this->adapterReturning(new Exif(camera: 'From EXIF')), false, $logger))->read(self::BROKEN);

        $this->assertSame([Exif::CAMERA => 'From EXIF'], $exif->toArray());
        $this->assertSame([
            'PHPExif: could not read the motion photo of ' . self::BROKEN . ': broken',
            'PHPExif: could not read the XMP embedded in ' . self::BROKEN . ': disk failure',
        ], array_column($logger->records, 'message'));
        $this->assertSame([LogLevel::WARNING, LogLevel::WARNING], array_column($logger->records, 'level'));
        $this->assertInstanceOf(RuntimeException::class, $logger->records[0]['context']['exception']);
        $this->assertSame(self::BROKEN, $logger->records[0]['context']['file']);
    }

    #[Group('logger')]
    public function testFailingXmpIsLogged(): void
    {
        $logger = new ErrorLoggingTestFailingLogger(failingCall: 2);

        $exif = (new Reader($this->adapterReturning(new Exif(camera: 'From EXIF')), false, $logger))->read(self::BROKEN);

        $this->assertSame([Exif::CAMERA => 'From EXIF'], $exif->toArray());
        $this->assertNull($exif->xmp);
        $this->assertSame([
            'PHPExif: could not look for the video of the motion photo ' . self::BROKEN . ': disk failure',
            'PHPExif: could not read the XMP of ' . self::BROKEN . ': broken',
        ], array_column($logger->records, 'message'));
        $this->assertSame([LogLevel::WARNING, LogLevel::WARNING], array_column($logger->records, 'level'));
        $this->assertInstanceOf(RuntimeException::class, $logger->records[1]['context']['exception']);
        $this->assertSame(self::BROKEN, $logger->records[1]['context']['file']);
    }

    #[Group('logger')]
    public function testUnreadableFileIsLoggedAndTheExifDataKept(): void
    {
        $adapter = $this->adapterReturning(new Exif(camera: 'From EXIF'));

        $exif = (new Reader($adapter, true, $this->logger))->read(self::BROKEN);

        $this->assertSame('From EXIF', $exif->camera);
        $this->assertSame([LogLevel::WARNING, LogLevel::WARNING, LogLevel::WARNING], $this->logger->levels());
        $this->assertSame([
            'PHPExif: could not look for the video of the motion photo ' . self::BROKEN . ': disk failure',
            'PHPExif: could not read the XMP embedded in ' . self::BROKEN . ': disk failure',
            'PHPExif: could not read the XMP sidecar ' . self::BROKEN . '.xmp: disk failure',
        ], array_column($this->logger->records, 'message'));
        foreach ($this->logger->records as $record) {
            $this->assertInstanceOf(RuntimeException::class, $record['context']['exception']);
        }
    }

    #[Group('logger')]
    public function testEmbeddedXmpLogsWhyItCouldNotBeRead(): void
    {
        $this->assertSame([], EmbeddedXmp::read(self::BROKEN, $this->logger));
        $this->assertSame([LogLevel::WARNING], $this->logger->levels());
        $this->assertSame(self::BROKEN, $this->logger->records[0]['context']['file']);
    }

    #[Group('logger')]
    public function testXmpSidecarLogsWhyItCouldNotBeRead(): void
    {
        $this->assertSame([], XmpSidecar::read(self::BROKEN, $this->logger));
        $this->assertSame([LogLevel::WARNING], $this->logger->levels());
        $this->assertSame(self::BROKEN . '.xmp', $this->logger->records[0]['context']['file']);
    }

    #[Group('logger')]
    public function testMotionPhotoLocatorLogsWhyItCouldNotRead(): void
    {
        $this->assertSame(0, MotionPhotoLocator::locate(self::BROKEN, $this->logger));
        $this->assertSame([LogLevel::WARNING], $this->logger->levels());
        $this->assertSame(self::BROKEN, $this->logger->records[0]['context']['file']);
    }

    #[Group('logger')]
    public function testXmpReaderGivesTheLoggerToTheFileAndSidecarReaders(): void
    {
        $this->assertNull(XmpReader::fromFile(self::BROKEN, true, $this->logger));
        $this->assertSame([LogLevel::WARNING, LogLevel::WARNING], $this->logger->levels());
    }

    #[Group('logger')]
    public function testUnreadableFileWithoutLoggerStillYieldsNothing(): void
    {
        $this->assertSame([], EmbeddedXmp::read(self::BROKEN));
        $this->assertSame([], XmpSidecar::read(self::BROKEN));
        $this->assertSame(0, MotionPhotoLocator::locate(self::BROKEN));
    }

    #[Group('logger')]
    public function testNothingIsLoggedForAGoodFile(): void
    {
        Reader::factory(ReaderType::NATIVE, '', true, $this->logger)->read(self::FILES . 'xmp/lightroom.jpg');

        $this->assertSame([], $this->logger->records);
    }

    #[Group('logger')]
    public function testNativeLogsWhyExifCouldNotBeRead(): void
    {
        $file = self::FILES . 'xmp/sample.png';

        Reader::factory(ReaderType::NATIVE, logger: $this->logger)->read($file);

        $this->assertSame([LogLevel::DEBUG], $this->logger->levels());
        $message = $this->logger->records[0]['message'];
        // PHP < 8.5 names the file in the warning: "exif_read_data(sample.png): File not supported"
        $this->assertStringStartsWith('PHPExif: exif_read_data could not read ' . $file . ': exif_read_data(', $message);
        $this->assertStringEndsWith('): File not supported', $message);
    }

    #[Group('logger')]
    public function testNativeLogsWhyTheSizeCouldNotBeRead(): void
    {
        $file = self::FILES . 'xmp/README.md';

        Reader::factory(ReaderType::NATIVE, logger: $this->logger)->read($file);

        $this->assertSame([LogLevel::DEBUG, LogLevel::DEBUG], $this->logger->levels());
        $this->assertStringStartsWith(
            'PHPExif: could not read the size of ' . $file,
            $this->logger->records[1]['message']
        );
        $this->assertInstanceOf(\Safe\Exceptions\ImageException::class, $this->logger->records[1]['context']['exception']);
    }

    #[Group('logger')]
    public function testNativeLogsUnparsableIptc(): void
    {
        $jpeg = (string) file_get_contents(self::FILES . 'dsc_0003.jpg');
        $app13 = "Photoshop 3.0\x00no IPTC here";
        $file = $this->file("\xFF\xD8\xFF\xED" . pack('n', strlen($app13) + 2) . $app13 . substr($jpeg, 2));
        $adapter = new Native();
        $adapter->setLogger($this->logger);

        $this->assertSame([], $adapter->getIptcData($file));
        $this->assertSame([LogLevel::DEBUG], $this->logger->levels());
        $this->assertStringStartsWith(
            'PHPExif: the IPTC data of ' . $file . ' could not be parsed',
            $this->logger->records[0]['message']
        );
    }

    #[Group('logger')]
    public function testImageMagickLogsUnparsableIptc(): void
    {
        $adapter = new ImageMagick();
        $adapter->setLogger($this->logger);

        $this->assertSame([], $adapter->getIptcData('no IPTC here'));
        $this->assertSame([LogLevel::DEBUG], $this->logger->levels());
        $this->assertInstanceOf(\Safe\Exceptions\ImageException::class, $this->logger->records[0]['context']['exception']);
    }

    #[Group('logger')]
    #[Group('exiftool')]
    public function testExiftoolLogsItsErrorOutput(): void
    {
        $file = '/nonexistent/' . uniqid() . '.jpg';
        $adapter = new Exiftool();
        $adapter->setLogger($this->logger);

        try {
            $adapter->getExifFromFile($file);
            $this->fail('exiftool cannot read a missing file');
        } catch (PhpExifReaderException) {
        }

        $this->assertSame([LogLevel::WARNING], $this->logger->levels());
        $record = $this->logger->records[0];
        $this->assertSame('PHPExif: exiftool exited with code 1: Error: File not found - ' . $file, $record['message']);
        $this->assertSame(1, $record['context']['exit_code']);
        $this->assertSame('Error: File not found - ' . $file, $record['context']['stderr']);
        $this->assertStringContainsString(escapeshellarg($file), $record['context']['command']);
    }

    #[Group('logger')]
    #[Group('exiftool')]
    public function testExiftoolLogsAFailureWithoutErrorOutput(): void
    {
        $adapter = new Exiftool();
        $adapter->setLogger($this->logger);
        $method = new ReflectionMethod(Exiftool::class, 'getCliOutput');

        $this->assertSame('', $method->invoke($adapter, 'exit 3'));
        $this->assertSame([LogLevel::WARNING], $this->logger->levels());
        $this->assertSame('PHPExif: exiftool exited with code 3: no error output', $this->logger->records[0]['message']);
    }

    #[Group('logger')]
    #[Group('exiftool')]
    public function testExiftoolLogsNothingWhenItSucceeds(): void
    {
        Reader::factory(ReaderType::EXIFTOOL, logger: $this->logger)->read(self::FILES . 'dsc_0003.jpg');

        $this->assertSame([], $this->logger->records);
    }

    #[Group('logger')]
    #[Group('ffprobe')]
    public function testFFprobeGivesTheLoggerToPhpFfmpeg(): void
    {
        $adapter = new FFprobe();
        $adapter->setLogger($this->logger);

        $adapter->getExifFromFile(self::FILES . 'IMG_3824.MOV');

        $this->assertContains(LogLevel::INFO, $this->logger->levels());
        $this->assertNotContains(LogLevel::WARNING, $this->logger->levels());
        $this->assertNotContains(LogLevel::ERROR, $this->logger->levels());
    }

    private function adapterReturning(Exif $exif): AdapterInterface
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('getExifFromFile')->willReturn($exif);

        return $adapter;
    }

    private function file(string $bytes): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'phpexif-log-');
        $this->files[] = $path;
        file_put_contents($path, $bytes);

        return $path;
    }
}

/**
 * Keeps what is logged
 */
final class ErrorLoggingTestLogger extends AbstractLogger
{
    /**
     * @var list<array{level: string, message: string, context: array<string, mixed>}>
     */
    public array $records = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->records[] = ['level' => (string) $level, 'message' => (string) $message, 'context' => $context];
    }

    /**
     * @return list<string>
     */
    public function levels(): array
    {
        return array_column($this->records, 'level');
    }
}

/**
 * Keeps what is logged, but throws instead of logging its given call
 */
final class ErrorLoggingTestFailingLogger extends AbstractLogger
{
    /**
     * @var list<array{level: string, message: string, context: array<string, mixed>}>
     */
    public array $records = [];

    private int $calls = 0;

    public function __construct(private readonly int $failingCall)
    {
    }

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        if (++$this->calls === $this->failingCall) {
            throw new RuntimeException('broken');
        }
        $this->records[] = ['level' => (string) $level, 'message' => (string) $message, 'context' => $context];
    }
}

/**
 * A file system where every file exists, is readable and opens, but fails
 * to be read, like a file on a failing disk
 */
final class ErrorLoggingTestBrokenStream
{
    public const PROTOCOL = 'phpexif-broken';

    /** @var resource|null */
    public $context;

    /**
     * @return array{mode: int, size: int}
     */
    public function url_stat(string $path, int $flags): array
    {
        return ['mode' => 0100444, 'size' => 100];
    }

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return true;
    }

    public function stream_read(int $count): string
    {
        throw new RuntimeException('disk failure');
    }

    public function stream_seek(int $offset, int $whence): bool
    {
        return true;
    }

    public function stream_tell(): int
    {
        return 0;
    }

    public function stream_eof(): bool
    {
        return false;
    }

    /**
     * @return array{mode: int, size: int}
     */
    public function stream_stat(): array
    {
        return $this->url_stat('', 0);
    }
}
