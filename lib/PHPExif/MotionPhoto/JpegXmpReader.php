<?php

namespace PHPExif\MotionPhoto;

use PHPExif\Xmp\Container\BinaryFile;

use function Safe\fread;
use function Safe\ftell;
use function Safe\unpack;

/**
 * Walks the marker segments of a JPEG header, from SOI to SOS, and picks the
 * standard XMP packet and, if asked, the extended XMP segments.
 *
 * Only the header is read: the walk stops at the start-of-scan marker, so
 * the entropy-coded image data and anything appended to the file (gain map,
 * motion photo video) are never touched. Every segment length is checked
 * against the file size before it is trusted, and the walk gives up after
 * {@see MAX_SEGMENTS} segments or {@see MAX_FILL_BYTES} fill bytes, so a
 * crafted file cannot keep it busy for long. Extended XMP segments are kept
 * up to {@see MAX_EXTENDED_XMP} bytes, so they cannot exhaust the memory.
 */
final class JpegXmpReader
{
    /**
     * Most segments before the image data: real files have a few dozen,
     * a few hundred with a large extended XMP.
     */
    public const MAX_SEGMENTS = 4096;

    /**
     * Most `0xFF` fill bytes before a marker: real files have a handful at most.
     */
    public const MAX_FILL_BYTES = 4096;

    /**
     * Most bytes of extended XMP segments kept: the largest extended packet
     * that is assembled, {@see BinaryFile::MAX_READ}, with the headers of its
     * segments. Beyond, the extension is dropped and the walk goes on, so the
     * standard packet and the start of the image data are still found.
     */
    public const MAX_EXTENDED_XMP = BinaryFile::MAX_READ + 64 * 1024;

    private const SOI = "\xFF\xD8";
    private const MARKER_PREFIX = 0xFF;
    private const SOS = 0xDA;
    private const APP1 = 0xE1;
    private const XMP_NAMESPACE = "http://ns.adobe.com/xap/1.0/\x00";
    private const EXTENDED_XMP_NAMESPACE = "http://ns.adobe.com/xmp/extension/\x00";

    /**
     * @param resource $stream          readable stream positioned at the start of the file
     * @param int      $fileSize        size of the file in bytes
     * @param bool     $withExtendedXmp also collect the extended XMP segments, which
     *                                  hold what does not fit in the 64 KiB of the standard packet
     *
     * @return JpegHeader|null null if the stream is not a well-formed JPEG header
     */
    public static function read($stream, int $fileSize, bool $withExtendedXmp = false): ?JpegHeader
    {
        if (self::readBytes($stream, 2) !== self::SOI) {
            return null;
        }

        $xmp = null;
        $extendedXmp = [];
        $extendedLength = 0;
        $collectsExtendedXmp = $withExtendedXmp;
        for ($segments = 0; $segments < self::MAX_SEGMENTS; $segments++) {
            $marker = self::readMarker($stream);
            if ($marker === null) {
                return null;
            }
            if ($marker === self::SOS) {
                return new JpegHeader($xmp, ftell($stream) - 2, $extendedXmp);
            }

            $payloadLength = self::readPayloadLength($stream, $fileSize);
            if ($payloadLength === null) {
                return null;
            }

            $wantsPayload = $marker === self::APP1 && ($xmp === null || $collectsExtendedXmp);
            $payload = $wantsPayload ? self::readBytes($stream, $payloadLength) : self::skip($stream, $payloadLength);
            $xmp ??= self::withoutPrefix($payload, self::XMP_NAMESPACE);
            $extended = $collectsExtendedXmp ? self::withoutPrefix($payload, self::EXTENDED_XMP_NAMESPACE) : null;
            if ($extended === null) {
                continue;
            }
            $extendedLength += strlen($extended);
            if ($extendedLength > self::MAX_EXTENDED_XMP) {
                // More than one packet can hold: free what was kept, and keep nothing more.
                $collectsExtendedXmp = false;
                $extendedXmp = [];
            } else {
                $extendedXmp[] = $extended;
            }
        }

        return null;
    }

    /**
     * Reads the next marker code, skipping `0xFF` fill bytes.
     *
     * @param resource $stream
     *
     * @return int|null null at the end of the stream, if no marker prefix
     *                  follows, or after too many fill bytes
     */
    private static function readMarker($stream): ?int
    {
        if (self::readByte($stream) !== self::MARKER_PREFIX) {
            return null;
        }

        for ($fillBytes = 0; $fillBytes <= self::MAX_FILL_BYTES; $fillBytes++) {
            $code = self::readByte($stream);
            if ($code !== self::MARKER_PREFIX) {
                return $code;
            }
        }

        return null;
    }

    /**
     * Reads a segment length and returns the length of its payload.
     *
     * @param resource $stream
     *
     * @return int|null null if the length is invalid or the payload runs past the end of the file
     */
    private static function readPayloadLength($stream, int $fileSize): ?int
    {
        $bytes = self::readBytes($stream, 2);
        if (strlen($bytes) !== 2) {
            return null;
        }

        $segmentLength = unpack('n', $bytes)[1];
        if (!is_int($segmentLength)) {
            return null;
        }

        $payloadLength = $segmentLength - 2;
        $isValid = $payloadLength >= 0 && ftell($stream) + $payloadLength <= $fileSize;

        return $isValid ? $payloadLength : null;
    }

    /**
     * @return string|null the rest of `$payload` if it starts with the namespace `$prefix`
     */
    private static function withoutPrefix(string $payload, string $prefix): ?string
    {
        return str_starts_with($payload, $prefix) ? substr($payload, strlen($prefix)) : null;
    }

    /**
     * @param resource $stream
     *
     * @phpstan-impure
     */
    private static function readByte($stream): ?int
    {
        $byte = self::readBytes($stream, 1);

        return $byte === '' ? null : ord($byte);
    }

    /**
     * @param resource $stream
     *
     * @return string fewer than `$length` bytes at the end of the stream
     *
     * @phpstan-impure
     */
    private static function readBytes($stream, int $length): string
    {
        return $length < 1 ? '' : fread($stream, $length);
    }

    /**
     * @param resource $stream
     *
     * @return string always empty, so callers can treat a skipped payload like a read one
     */
    private static function skip($stream, int $length): string
    {
        fseek($stream, $length, SEEK_CUR);

        return '';
    }
}
