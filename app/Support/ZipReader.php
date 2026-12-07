<?php

namespace App\Support;

use RuntimeException;

/**
 * Minimal, dependency-free, security-hardened ZIP archive reader.
 *
 * Defends against ZIP bombs (bounded archive size, entry count, per-entry and
 * cumulative decompressed bytes via gzinflate length cap) and Zip-Slip path
 * traversal entries.
 */
class ZipReader
{
    private const MAX_ARCHIVE_BYTES = 15728640; // 15 MB

    private const MAX_ENTRIES = 250;

    private const MAX_ENTRY_UNCOMPRESSED_BYTES = 26214400; // 25 MB

    private const MAX_TOTAL_UNCOMPRESSED_BYTES = 52428800; // 50 MB

    private string $data;

    private int $totalExtractedBytes = 0;

    /**
     * @var array<string, array{offset: int, method: int, size: int, uncompressed_size: int}>
     */
    private array $entries = [];

    public function __construct(string $path)
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('File tidak dapat dibaca.');
        }

        $fileSize = @filesize($path);
        if ($fileSize === false || $fileSize <= 0 || $fileSize > self::MAX_ARCHIVE_BYTES) {
            throw new RuntimeException('Ukuran arsip ZIP tidak valid atau melebihi batas aman.');
        }

        $data = @file_get_contents($path);

        if ($data === false) {
            throw new RuntimeException('File tidak dapat dibaca.');
        }

        $this->data = $data;
        $this->readCentralDirectory();
    }

    /**
     * @return array<int, string>
     */
    public function names(): array
    {
        return array_keys($this->entries);
    }

    public function get(string $name): ?string
    {
        if (! isset($this->entries[$name])) {
            return null;
        }

        $entry = $this->entries[$name];

        if ($entry['uncompressed_size'] > self::MAX_ENTRY_UNCOMPRESSED_BYTES) {
            throw new RuntimeException('Ukuran entri arsip melebihi batas aman (potensi ZIP bomb).');
        }

        $offset = $entry['offset'];

        if (substr($this->data, $offset, 4) !== "PK\x03\x04") {
            throw new RuntimeException('Header lokal tidak valid pada "'.$name.'".');
        }

        $nameLength = $this->u16($offset + 26);
        $extraLength = $this->u16($offset + 28);
        $dataStart = $offset + 30 + $nameLength + $extraLength;

        if ($dataStart < 0 || ($dataStart + $entry['size']) > strlen($this->data)) {
            throw new RuntimeException('Batas data arsip tidak valid pada "'.$name.'".');
        }

        $compressed = substr($this->data, $dataStart, $entry['size']);

        $content = match ($entry['method']) {
            0 => $compressed,
            8 => @gzinflate($compressed, self::MAX_ENTRY_UNCOMPRESSED_BYTES + 1),
            default => throw new RuntimeException(
                'Metode kompresi ZIP tidak didukung ('.$entry['method'].') pada "'.$name.'".'
            ),
        };

        if ($content === false) {
            throw new RuntimeException('Dekompresi gagal atau melebihi batas keamanan pada "'.$name.'".');
        }

        $actualLength = strlen($content);
        if ($actualLength > self::MAX_ENTRY_UNCOMPRESSED_BYTES) {
            throw new RuntimeException('Ukuran hasil ekstraksi melebihi batas aman (potensi ZIP bomb).');
        }

        $this->totalExtractedBytes += $actualLength;
        if ($this->totalExtractedBytes > self::MAX_TOTAL_UNCOMPRESSED_BYTES) {
            throw new RuntimeException('Total ukuran ekstraksi arsip melebihi batas aman (potensi ZIP bomb).');
        }

        return $content;
    }

    private function readCentralDirectory(): void
    {
        $end = $this->findEndOfCentralDirectory();
        $count = $this->u16($end + 10);
        $position = $this->u32($end + 16);

        if ($count > self::MAX_ENTRIES) {
            throw new RuntimeException('Jumlah entri di dalam arsip melebihi batas aman.');
        }

        $declaredTotal = 0;

        for ($i = 0; $i < $count; $i++) {
            if (substr($this->data, $position, 4) !== "PK\x01\x02") {
                break;
            }

            $method = $this->u16($position + 10);
            $compressedSize = $this->u32($position + 20);
            $uncompressedSize = $this->u32($position + 24);
            $nameLength = $this->u16($position + 28);
            $extraLength = $this->u16($position + 30);
            $commentLength = $this->u16($position + 32);
            $localOffset = $this->u32($position + 42);
            $name = substr($this->data, $position + 46, $nameLength);

            if (
                $name === ''
                || str_contains($name, "\0")
                || str_starts_with($name, '/')
                || str_starts_with($name, '\\')
                || str_contains($name, '../')
                || str_contains($name, '..\\')
                || $name === '..'
            ) {
                throw new RuntimeException('Arsip mengandung jalur direktori tidak aman (Zip-Slip).');
            }

            $declaredTotal += $uncompressedSize;
            if ($uncompressedSize > self::MAX_ENTRY_UNCOMPRESSED_BYTES || $declaredTotal > self::MAX_TOTAL_UNCOMPRESSED_BYTES) {
                throw new RuntimeException('Ukuran arsip setelah ekstraksi melebihi batas aman (potensi ZIP bomb).');
            }

            $this->entries[$name] = [
                'offset' => $localOffset,
                'method' => $method,
                'size' => $compressedSize,
                'uncompressed_size' => $uncompressedSize,
            ];

            $position += 46 + $nameLength + $extraLength + $commentLength;
        }
    }

    private function findEndOfCentralDirectory(): int
    {
        $length = strlen($this->data);

        if ($length < 22) {
            throw new RuntimeException('File terlalu kecil untuk menjadi arsip ZIP.');
        }

        $signature = "PK\x05\x06";
        $minimum = max(0, $length - 22 - 65535);

        for ($i = $length - 22; $i >= $minimum; $i--) {
            if (substr($this->data, $i, 4) === $signature) {
                return $i;
            }
        }

        throw new RuntimeException('Struktur ZIP tidak ditemukan. Pastikan file berformat .xlsx.');
    }

    private function u16(int $offset): int
    {
        $chunk = substr($this->data, $offset, 2);

        if (strlen($chunk) < 2) {
            throw new RuntimeException('Struktur ZIP rusak (dibaca di luar batas).');
        }

        return unpack('v', $chunk)[1];
    }

    private function u32(int $offset): int
    {
        $chunk = substr($this->data, $offset, 4);

        if (strlen($chunk) < 4) {
            throw new RuntimeException('Struktur ZIP rusak (dibaca di luar batas).');
        }

        return unpack('V', $chunk)[1];
    }
}
