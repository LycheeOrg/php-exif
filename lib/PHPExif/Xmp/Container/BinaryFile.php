<?php

namespace PHPExif\Xmp\Container;

use function Safe\fread;
use function Safe\unpack;

/**
 * Bounds-checked random access to a stream of known size.
 *
 * Every read is checked against the size of the file and capped at
 * {@see MAX_READ} bytes before anything is allocated, so a corrupt or
 * malicious length field cannot make the reader run off the end of the file
 * or exhaust memory: it throws instead.
 *
 * @internal
 */
final class BinaryFile
{
    /**
     * Largest single read: bigger than any real XMP packet, Lightroom
     * edits with many masks included.
     */
    public const MAX_READ = 16 * 1024 * 1024;

    /**
     * @param resource $stream
     */
    public function __construct(
        private readonly mixed $stream,
        public readonly int $size,
    ) {
    }

    /**
     * @throws \UnexpectedValueException if the bytes are not all within the file, or too many
     */
    public function read(int $offset, int $length): string
    {
        if ($offset < 0 || $length < 0 || $length > self::MAX_READ || $offset > $this->size - $length) {
            throw new \UnexpectedValueException(sprintf('Cannot read %d bytes at offset %d', $length, $offset));
        }
        if ($length === 0) {
            return '';
        }

        fseek($this->stream, $offset);
        $bytes = fread($this->stream, $length);
        if (strlen($bytes) !== $length) {
            throw new \UnexpectedValueException(sprintf('Short read at offset %d', $offset));
        }

        return $bytes;
    }

    public function uint16(int $offset, bool $bigEndian = true): int
    {
        return self::unsigned($bigEndian ? 'n' : 'v', $this->read($offset, 2));
    }

    public function uint32(int $offset, bool $bigEndian = true): int
    {
        return self::unsigned($bigEndian ? 'N' : 'V', $this->read($offset, 4));
    }

    public function uint64(int $offset): int
    {
        return self::unsigned('J', $this->read($offset, 8));
    }

    /**
     * @throws \UnexpectedValueException if the value does not fit in a PHP integer
     */
    public static function unsigned(string $format, string $bytes): int
    {
        $value = unpack($format, $bytes)[1] ?? null;
        if (!is_int($value) || $value < 0) {
            throw new \UnexpectedValueException('Integer out of range');
        }

        return $value;
    }
}
