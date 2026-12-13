<?php

namespace PHPExif\Adapter;

use PHPExif\Exif;
use InvalidArgumentException;
use PHPExif\Mapper\Exiftool as MapperExiftool;
use PHPExif\Reader\PhpExifReaderException;
use Safe\Exceptions\ExecException;

use Safe\Exceptions\JsonException;

use function Safe\exec;
use function Safe\json_decode;
use function Safe\stream_get_contents;
use function Safe\fclose;
use function Safe\rewind;

/**
 * PHP Exif Exiftool Reader Adapter
 *
 * Uses native PHP functionality to read data from a file
 *
 * @category    PHPExif
 * @package     Reader
 */
class Exiftool extends AbstractAdapter
{
    public const TOOL_NAME = 'exiftool';

    /**
     * Path to the exiftool binary
     */
    protected string $toolPath = '';
    protected bool $numeric = true;
    /** @var array<string, string> charset per metadata type, eg. ["exif" => "UTF-8"] */
    protected array $encoding = [];
    protected string $mapperClass = MapperExiftool::class;

    /**
     * Set up Exiftool adapter
     *
     * @param array $options option to be passed to the parent
     * @param string $path optional path to the tool
     * @return self
     */
    public function __construct(array $options = [], string $path = '')
    {
        parent::__construct($options);
        $this->toolPath = $path;
    }

    /**
     * Setter for the exiftool binary path
     *
     * @param string $path The path to the exiftool binary
     * @return \PHPExif\Adapter\Exiftool Current instance
     * @throws \InvalidArgumentException When path is invalid
     */
    public function setToolPath(string $path): Exiftool
    {
        if (!file_exists($path)) {
            throw new InvalidArgumentException(
                sprintf(
                    'Given path (%1$s) to the exiftool binary is invalid',
                    $path
                )
            );
        }

        $this->toolPath = $path;

        return $this;
    }

    public function setNumeric(bool $numeric): void
    {
        $this->numeric = $numeric;
    }

    /**
     * @see  http://www.sno.phy.queensu.ca/~phil/exiftool/faq.html#Q10
     * @param array $encodings encoding parameters in an array eg. ["exif" => "UTF-8"]
     */
    public function setEncoding(array $encodings): void
    {
        $possible_keys = ["exif", "iptc", "id3", "photoshop", "quicktime",];
        $possible_values = ["UTF8", "cp65001", "UTF-8", "Thai", "cp874", "Latin", "cp1252",
            "Latin1", "MacRoman", "cp10000", "Mac", "Roman", "Latin2", "cp1250", "MacLatin2",
            "cp10029", "Cyrillic", "cp1251", "Russian", "MacCyrillic", "cp10007", "Greek",
            "cp1253", "MacGreek", "cp10006", "Turkish", "cp1254", "MacTurkish", "cp10081",
            "Hebrew", "cp1255", "MacRomanian", "cp10010", "Arabic", "cp1256", "MacIceland",
            "cp10079", "Baltic", "cp1257", "MacCroatian", "cp10082", "Vietnam", "cp1258",];
        foreach ($encodings as $type => $encoding) {
            if (in_array($type, $possible_keys, true) && in_array($encoding, $possible_values, true)) {
                $this->encoding[$type] = $encoding;
            }
        }
    }

    /**
     * Getter for the exiftool binary path
     * Lazy loads the "default" path
     */
    public function getToolPath(): string
    {
        if ($this->toolPath === '') {
            try {
                // Do not use "which": not available on sh
                $path = exec('command -v ' . self::TOOL_NAME);
                $this->setToolPath($path);
            } catch (ExecException $e) {
                $this->getLogger()->warning(
                    sprintf('PHPExif: could not find the %s binary: %s', self::TOOL_NAME, $e->getMessage()),
                    ['exception' => $e],
                );
            }
        }

        return $this->toolPath;
    }

    /**
     * Reads & parses the EXIF data from given file
     *
     * @return Exif Instance of Exif object with data
     * @throws PhpExifReaderException If the EXIF data could not be read
     */
    public function getExifFromFile(string $file): Exif
    {
        $encoding = '';
        if (count($this->encoding) > 0) {
            $encoding = '-charset ';
            foreach ($this->encoding as $key => $value) {
                $encoding .= escapeshellarg($key).'='.escapeshellarg($value);
            }
        }
        /**
         * @var string
         */
        $result = $this->getCliOutput(
            sprintf(
                '%1$s%3$s -j -a -G1 %5$s -c %4$s %2$s',
                $this->getToolPath(),
                escapeshellarg($file),
                $this->numeric ? ' -n' : '',
                escapeshellarg('%d deg %d\' %.4f"'),
                $encoding
            )
        );

        /**
         * @var string $result
         */
        $result = $this->convertToUTF8($result);

        try {
            $data = json_decode($result, true);
        } catch (JsonException) {
            // @codeCoverageIgnoreStart
            $data = false;
            // @codeCoverageIgnoreStart
        }
        // exiftool outputs a list holding one object per file
        $rawData = is_array($data) ? reset($data) : false;
        if (!is_array($rawData)) {
            // @codeCoverageIgnoreStart
            throw new PhpExifReaderException(
                'Could not decode exiftool output'
            );
            // @codeCoverageIgnoreEnd
        }

        // map the data:
        /**
         * @var \PHPExif\Mapper\Exiftool
         */
        $mapper = $this->getMapper();
        $mapper->setNumeric($this->numeric);
        $mappedData = $mapper->mapRawData($rawData);

        // hydrate a new Exif object
        $exif = new Exif();
        $hydrator = $this->getHydrator();
        $hydrator->hydrate($exif, $mappedData);
        $exif->setRawData($rawData);

        return $exif;
    }

    /**
     * Returns the output from given cli command
     *
     * Should the command fail, or write to its standard error, its exit code
     * and error output are logged as a warning.
     *
     * @return string|false
     * @throws PhpExifReaderException If the command can't be executed
     */
    protected function getCliOutput(string $command): string|false
    {
        // The error output goes to a temporary file rather than a pipe: a pipe
        // left unread while the output is read would block exiftool once full.
        // Without a temporary file, the error output is discarded, as it used to be.
        // @phpstan-ignore theCodingMachineSafe.function
        $stderr = \tmpfile();
        $descriptorspec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => $stderr === false ? ['pipe', 'a'] : $stderr,
        ];

        // @phpstan-ignore-next-line This is properly handle below, no need for the Safe version.
        $process = proc_open($command, $descriptorspec, $pipes);

        if (!is_resource($process)) {
            if ($stderr !== false) {
                fclose($stderr);
            }
            throw new PhpExifReaderException(
                'Could not open a resource to the exiftool binary'
            );
        }

        $result = stream_get_contents($pipes[1]);
        foreach ($pipes as $pipe) {
            fclose($pipe);
        }
        $exitCode = proc_close($process);
        $this->logErrors($command, $exitCode, $stderr);

        return $result;
    }

    /**
     * Logs the exit code and error output of a command that failed or wrote
     * to its standard error
     *
     * @param resource|false $stderr the file holding the error output, false if it was discarded
     */
    private function logErrors(string $command, int $exitCode, $stderr): void
    {
        $errors = '';
        if ($stderr !== false) {
            rewind($stderr);
            $errors = trim(stream_get_contents($stderr));
            fclose($stderr);
        }

        if ($exitCode === 0 && $errors === '') {
            return;
        }

        $this->getLogger()->warning(
            sprintf(
                'PHPExif: exiftool exited with code %d: %s',
                $exitCode,
                $errors === '' ? 'no error output' : $errors
            ),
            ['command' => $command, 'exit_code' => $exitCode, 'stderr' => $errors],
        );
    }
}
