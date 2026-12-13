<?php

namespace PHPExif\Xmp\Container;

/**
 * Bounds-checked sequential reads from a string, for the small binary
 * structures parsed in memory (ISOBMFF `iinf` and `iloc` boxes).
 *
 * @internal
 */
final class ByteReader
{
    private int $position = 0;

    public function __construct(private readonly string $bytes)
    {
    }

    public function remaining(): int
    {
        return strlen($this->bytes) - $this->position;
    }

    /**
     * @throws \UnexpectedValueException past the end of the bytes
     */
    public function bytes(int $length): string
    {
        if ($length < 0 || $length > $this->remaining()) {
            throw new \UnexpectedValueException('Unexpected end of data');
        }
        $bytes = substr($this->bytes, $this->position, $length);
        $this->position += $length;

        return $bytes;
    }

    public function uint8(): int
    {
        return ord($this->bytes(1));
    }

    public function uint16(): int
    {
        return BinaryFile::unsigned('n', $this->bytes(2));
    }

    public function uint32(): int
    {
        return BinaryFile::unsigned('N', $this->bytes(4));
    }

    /**
     * An unsigned big-endian integer of 0, 4 or 8 bytes, as sized by an ISOBMFF field.
     *
     * @throws \UnexpectedValueException for any other size
     */
    public function uint(int $size): int
    {
        return match ($size) {
            0 => 0,
            4 => $this->uint32(),
            8 => BinaryFile::unsigned('J', $this->bytes(8)),
            default => throw new \UnexpectedValueException(sprintf('Unsupported integer size %d', $size)),
        };
    }

    /**
     * A NUL-terminated string, without its terminator.
     */
    public function string(): string
    {
        $end = strpos($this->bytes, "\x00", $this->position);
        if ($end === false) {
            throw new \UnexpectedValueException('Unterminated string');
        }
        $string = $this->bytes($end - $this->position);
        $this->position++;

        return $string;
    }
}
