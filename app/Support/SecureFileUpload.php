<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ZipArchive;

/**
 * Centralized security validator and deduplicating storage helper for incoming uploads.
 *
 * Defends against:
 * - Spoofed extensions / MIME mismatch / double extensions (e.g. shell.php.jpg)
 * - Disguised scripts, HTML, SVG XSS, and polyglot PHP payloads
 * - Decompression bombs (oversized image dimensions or ZIP bombs inside OOXML)
 * - Macro-enabled Office payloads (vbaProject.bin) and Zip-Slip paths
 * - Path traversal, filename collisions, orphaned files, and duplicate uploads (SHA-256)
 */
class SecureFileUpload
{
    private const MAX_IMAGE_WIDTH = 8000;

    private const MAX_IMAGE_HEIGHT = 8000;

    private const MAX_ZIP_ENTRIES = 250;

    private const MAX_ZIP_UNCOMPRESSED_BYTES = 52428800; // 50 MB

    /**
     * Blocked extensions anywhere in the filename (prevents double-extension tricks).
     *
     * @var array<int, string>
     */
    private const DANGEROUS_EXTENSIONS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8',
        'pht', 'shtml', 'cgi', 'pl', 'py', 'rb', 'sh', 'bash', 'bat',
        'cmd', 'com', 'exe', 'msi', 'dll', 'scr', 'vbs', 'vbe', 'js',
        'jse', 'mjs', 'hta', 'html', 'htm', 'xhtml', 'svg', 'svgz',
        'xml', 'xsl', 'asp', 'aspx', 'jsp', 'jspx', 'htaccess', 'htpasswd',
    ];

    /**
     * Allowed image MIME types mapped to canonical safe extensions.
     *
     * @var array<string, string>
     */
    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Allowed document + image MIME types mapped to canonical safe extensions.
     *
     * @var array<string, string>
     */
    private const DOCUMENT_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        // Some PHP/libmagic builds identify OOXML archives as generic ZIP; verified via internal structure below.
        'application/zip' => 'zip_ooxml',
        'application/x-zip-compressed' => 'zip_ooxml',
    ];

    /**
     * Validate and store an image upload inside public/uploads/{subDir}.
     *
     * @return array{path: string, hash: string, reused: bool}
     */
    public static function storeImage(
        UploadedFile $file,
        string $subDir,
        string $prefix,
        string $fieldName = 'image',
        ?string $existingRelativePath = null,
        int $maxBytes = 5242880
    ): array {
        return self::store($file, $subDir, $prefix, self::IMAGE_MIMES, $fieldName, $existingRelativePath, $maxBytes);
    }

    /**
     * Validate and store a document or image upload inside public/uploads/{subDir}.
     *
     * @return array{path: string, hash: string, reused: bool}
     */
    public static function storeDocument(
        UploadedFile $file,
        string $subDir,
        string $prefix,
        string $fieldName = 'evidence',
        ?string $existingRelativePath = null,
        int $maxBytes = 5242880
    ): array {
        return self::store($file, $subDir, $prefix, self::DOCUMENT_MIMES, $fieldName, $existingRelativePath, $maxBytes);
    }

    /**
     * Strictly validate an incoming .xlsx workbook before parsing it.
     */
    public static function validateXlsx(UploadedFile $file, string $fieldName = 'file', int $maxBytes = 10485760): void
    {
        self::assertBasicFileIntegrity($file, $fieldName, $maxBytes);
        self::assertSafeClientFilename($file, $fieldName);

        $clientExt = strtolower((string) $file->getClientOriginalExtension());
        if ($clientExt !== 'xlsx') {
            self::fail($fieldName, 'Format file harus .xlsx yang valid.');
        }

        $realPath = (string) $file->getRealPath();
        $header = self::readBytes($realPath, 16);

        if (! str_starts_with($header, "PK\x03\x04")) {
            self::fail($fieldName, 'File bukan arsip Excel (.xlsx) yang valid (header tidak cocok).');
        }

        self::inspectOoxmlArchive($realPath, 'xlsx', $fieldName);
    }

    /**
     * Compute SHA-256 hash of an uploaded file.
     */
    public static function hash(UploadedFile $file): string
    {
        $realPath = (string) $file->getRealPath();
        $hash = $realPath !== '' ? @hash_file('sha256', $realPath) : false;

        if (! is_string($hash)) {
            throw new RuntimeException('Gagal memverifikasi integritas file.');
        }

        return $hash;
    }

    /**
     * Safely delete an existing uploaded file only if it strictly lives inside public/uploads/{subDir}.
     */
    public static function deleteManagedFile(?string $relativePath, string $subDir): void
    {
        if (! $relativePath) {
            return;
        }

        $cleanSubDir = trim(str_replace('\\', '/', $subDir), '/');
        $baseDir = realpath(public_path('uploads/'.$cleanSubDir));
        $target = realpath(public_path(ltrim($relativePath, '/')));

        if ($baseDir === false || $target === false) {
            return;
        }

        $normalizedBase = rtrim(str_replace('\\', '/', $baseDir), '/').'/';
        $normalizedTarget = str_replace('\\', '/', $target);

        if (str_starts_with($normalizedTarget, $normalizedBase) && is_file($target)) {
            @unlink($target);
        }
    }

    /**
     * Ensure public/uploads/.htaccess exists to block script execution & directory browsing.
     */
    public static function ensureUploadDirHardened(): void
    {
        $uploadsRoot = public_path('uploads');
        if (! is_dir($uploadsRoot)) {
            mkdir($uploadsRoot, 0755, true);
        }

        $htaccess = $uploadsRoot.DIRECTORY_SEPARATOR.'.htaccess';
        if (! is_file($htaccess)) {
            $rules = <<<'HTACCESS'
Options -Indexes -ExecCGI

<IfModule mod_php.c>
    php_flag engine off
</IfModule>
<IfModule mod_php7.c>
    php_flag engine off
</IfModule>
<IfModule mod_php8.c>
    php_flag engine off
</IfModule>

<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
</IfModule>

<FilesMatch "\.(?i:php|phtml|phar|php[3-8]|pht|shtml|cgi|pl|py|rb|sh|bat|cmd|exe|dll|js|mjs|hta|html|htm|xhtml|svg|svgz|xml|asp|aspx|jsp)$">
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order allow,deny
        Deny from all
    </IfModule>
</FilesMatch>
HTACCESS;

            @file_put_contents($htaccess, $rules."\n");
        }
    }

    /**
     * Core validation, signature inspection, deduplication, and storage pipeline.
     *
     * @param  array<string, string>  $allowedMimeMap
     * @return array{path: string, hash: string, reused: bool}
     */
    private static function store(
        UploadedFile $file,
        string $subDir,
        string $prefix,
        array $allowedMimeMap,
        string $fieldName,
        ?string $existingRelativePath,
        int $maxBytes
    ): array {
        self::assertBasicFileIntegrity($file, $fieldName, $maxBytes);
        self::assertSafeClientFilename($file, $fieldName);

        $realPath = (string) $file->getRealPath();
        $detectedMime = strtolower((string) ($file->getMimeType() ?: ''));

        if (! isset($allowedMimeMap[$detectedMime])) {
            self::fail($fieldName, 'Tipe file tidak diizinkan atau isi file tidak sesuai format yang aman.');
        }

        $canonicalExt = $allowedMimeMap[$detectedMime];

        // Resolve generic ZIP MIME strictly into docx or xlsx by inspecting internal OOXML entries.
        if ($canonicalExt === 'zip_ooxml') {
            $clientExt = strtolower((string) $file->getClientOriginalExtension());
            if (! in_array($clientExt, ['docx', 'xlsx'], true)) {
                self::fail($fieldName, 'Arsip ZIP umum tidak diizinkan. Unggah dokumen .docx atau .xlsx yang valid.');
            }
            $canonicalExt = $clientExt;
        }

        // Verify raw binary magic bytes & internal file structure.
        self::inspectContentSignature($realPath, $canonicalExt, $fieldName);

        // Compute content SHA-256 to deduplicate identical files on disk.
        $fileHash = self::hash($file);
        $cleanSubDir = trim(str_replace('\\', '/', $subDir), '/');

        if ($existingRelativePath) {
            $existingFull = public_path(ltrim($existingRelativePath, '/'));
            if (is_file($existingFull) && @hash_file('sha256', $existingFull) === $fileHash) {
                return [
                    'path' => ltrim(str_replace('\\', '/', $existingRelativePath), '/'),
                    'hash' => $fileHash,
                    'reused' => true,
                ];
            }
        }

        self::ensureUploadDirHardened();

        $directory = public_path('uploads/'.$cleanSubDir);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix) ?: 'file';
        $filename = sprintf(
            '%s-%s-%s.%s',
            $safePrefix,
            substr($fileHash, 0, 12),
            bin2hex(random_bytes(6)),
            $canonicalExt
        );

        $file->move($directory, $filename);
        $newRelativePath = 'uploads/'.$cleanSubDir.'/'.$filename;

        if ($existingRelativePath && $existingRelativePath !== $newRelativePath) {
            self::deleteManagedFile($existingRelativePath, $cleanSubDir);
        }

        return [
            'path' => $newRelativePath,
            'hash' => $fileHash,
            'reused' => false,
        ];
    }

    private static function assertBasicFileIntegrity(UploadedFile $file, string $fieldName, int $maxBytes): void
    {
        if (! $file->isValid()) {
            self::fail($fieldName, 'Upload file gagal atau terputus. Silakan unggah ulang.');
        }

        $realPath = (string) $file->getRealPath();
        if ($realPath === '' || ! is_file($realPath) || ! is_readable($realPath)) {
            self::fail($fieldName, 'File sementara tidak dapat dibaca.');
        }

        $size = (int) ($file->getSize() ?: filesize($realPath));
        if ($size <= 0) {
            self::fail($fieldName, 'File kosong tidak dapat diproses.');
        }

        if ($size > $maxBytes) {
            $mb = round($maxBytes / 1048576, 1);
            self::fail($fieldName, "Ukuran file melebihi batas maksimal {$mb} MB.");
        }
    }

    private static function assertSafeClientFilename(UploadedFile $file, string $fieldName): void
    {
        $originalName = (string) $file->getClientOriginalName();

        if (str_contains($originalName, "\0") || str_contains($originalName, '..') || str_contains($originalName, '/') || str_contains($originalName, '\\')) {
            self::fail($fieldName, 'Nama file mengandung karakter tidak aman.');
        }

        $segments = explode('.', strtolower($originalName));
        if (count($segments) >= 2) {
            // Check every extension segment after the basename (blocks shell.php.jpg, payload.html.pdf, etc.).
            foreach (array_slice($segments, 1) as $extSegment) {
                $clean = trim($extSegment);
                if (in_array($clean, self::DANGEROUS_EXTENSIONS, true)) {
                    self::fail($fieldName, 'File mengandung ekstensi berbahaya dan ditolak demi keamanan.');
                }
            }
        }
    }

    private static function inspectContentSignature(string $realPath, string $ext, string $fieldName): void
    {
        $header = self::readBytes($realPath, 32);

        if (in_array($ext, ['jpg', 'png', 'webp'], true)) {
            $validMagic = match ($ext) {
                'jpg' => str_starts_with($header, "\xFF\xD8\xFF"),
                'png' => str_starts_with($header, "\x89PNG\r\n\x1A\n"),
                'webp' => substr($header, 0, 4) === 'RIFF' && substr($header, 8, 4) === 'WEBP',
            };

            if (! $validMagic) {
                self::fail($fieldName, 'Signature file gambar tidak valid atau file telah dimodifikasi.');
            }

            $info = @getimagesize($realPath);
            if ($info === false || empty($info[0]) || empty($info[1])) {
                self::fail($fieldName, 'File gambar rusak atau tidak dapat diverifikasi.');
            }

            if ((int) $info[0] > self::MAX_IMAGE_WIDTH || (int) $info[1] > self::MAX_IMAGE_HEIGHT) {
                self::fail($fieldName, 'Dimensi gambar terlalu besar (maksimal 8000x8000 piksel).');
            }

            // Scan raw bytes for embedded PHP/script polyglot payloads.
            $raw = @file_get_contents($realPath);
            if (is_string($raw) && preg_match('/<\?(php|=)|\<\s*script\b/i', $raw) === 1) {
                self::fail($fieldName, 'File gambar mengandung kode tersembunyi yang mencurigakan dan ditolak.');
            }

            return;
        }

        if ($ext === 'pdf') {
            if (! str_starts_with($header, '%PDF-')) {
                self::fail($fieldName, 'File PDF tidak memiliki header %PDF yang valid.');
            }

            $raw = @file_get_contents($realPath);
            if (is_string($raw) && preg_match('/\/JavaScript\b|\/JS\s*[\(<]|\/Launch\b|<\?(php|=)/i', $raw) === 1) {
                self::fail($fieldName, 'File PDF mengandung skrip/aksi aktif berbahaya dan ditolak.');
            }

            return;
        }

        if (in_array($ext, ['doc', 'xls'], true)) {
            if (! str_starts_with($header, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
                self::fail($fieldName, 'File Office lama (.doc/.xls) tidak memiliki signature yang valid.');
            }

            return;
        }

        if (in_array($ext, ['docx', 'xlsx'], true)) {
            if (! str_starts_with($header, "PK\x03\x04")) {
                self::fail($fieldName, 'File Office (.docx/.xlsx) tidak memiliki struktur arsip yang valid.');
            }

            self::inspectOoxmlArchive($realPath, $ext, $fieldName);
        }
    }

    /**
     * Inspect an OOXML archive (.xlsx / .docx) for Zip-Slip, macros, ZIP bombs, and expected root entries.
     */
    private static function inspectOoxmlArchive(string $realPath, string $expectedExt, string $fieldName): void
    {
        $requiredMarker = $expectedExt === 'xlsx' ? 'xl/workbook.xml' : 'word/document.xml';

        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive;
            if ($zip->open($realPath) !== true) {
                self::fail($fieldName, 'File arsip Office rusak dan tidak dapat dibuka.');
            }

            try {
                if ($zip->numFiles <= 0 || $zip->numFiles > self::MAX_ZIP_ENTRIES) {
                    self::fail($fieldName, 'Jumlah entri di dalam file melebihi batas aman.');
                }

                $hasContentTypes = false;
                $hasMarker = false;
                $totalUncompressed = 0;

                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $stat = $zip->statIndex($i);
                    if (! is_array($stat)) {
                        continue;
                    }

                    $entryName = (string) ($stat['name'] ?? '');
                    self::assertSafeZipEntryName($entryName, $fieldName);

                    $lower = strtolower($entryName);
                    if (str_contains($lower, 'vbaproject.bin') || str_ends_with($lower, '.bin') && str_contains($lower, 'macro')) {
                        self::fail($fieldName, 'File mengandung macro (VBA) yang tidak diizinkan demi keamanan.');
                    }

                    $entrySize = (int) ($stat['size'] ?? 0);
                    if ($entrySize < 0 || $entrySize > self::MAX_ZIP_UNCOMPRESSED_BYTES) {
                        self::fail($fieldName, 'Ukuran data terkompresi di dalam file melebihi batas aman (potensi ZIP bomb).');
                    }

                    $totalUncompressed += $entrySize;
                    if ($totalUncompressed > self::MAX_ZIP_UNCOMPRESSED_BYTES) {
                        self::fail($fieldName, 'Total ukuran isi file setelah ekstraksi melebihi batas aman (potensi ZIP bomb).');
                    }

                    if ($entryName === '[Content_Types].xml') {
                        $hasContentTypes = true;
                    }

                    if ($entryName === $requiredMarker) {
                        $hasMarker = true;
                    }
                }

                if (! $hasContentTypes || ! $hasMarker) {
                    self::fail($fieldName, "Struktur file .{$expectedExt} tidak valid atau korup.");
                }
            } finally {
                $zip->close();
            }

            return;
        }

        // Fallback when PHP's native zip extension is disabled: use hardened pure-PHP ZipReader.
        try {
            $reader = new ZipReader($realPath);
            $names = $reader->names();
        } catch (\Throwable) {
            self::fail($fieldName, 'File arsip Office rusak atau melewati batas keamanan.');
        }

        $hasContentTypes = false;
        $hasMarker = false;

        foreach ($names as $entryName) {
            self::assertSafeZipEntryName($entryName, $fieldName);
            $lower = strtolower($entryName);
            if (str_contains($lower, 'vbaproject.bin')) {
                self::fail($fieldName, 'File mengandung macro (VBA) yang tidak diizinkan demi keamanan.');
            }
            if ($entryName === '[Content_Types].xml') {
                $hasContentTypes = true;
            }
            if ($entryName === $requiredMarker) {
                $hasMarker = true;
            }
        }

        if (! $hasContentTypes || ! $hasMarker) {
            self::fail($fieldName, "Struktur file .{$expectedExt} tidak valid atau korup.");
        }
    }

    private static function assertSafeZipEntryName(string $entryName, string $fieldName): void
    {
        if (
            $entryName === ''
            || str_contains($entryName, "\0")
            || str_starts_with($entryName, '/')
            || str_starts_with($entryName, '\\')
            || str_contains($entryName, '../')
            || str_contains($entryName, '..\\')
            || $entryName === '..'
        ) {
            self::fail($fieldName, 'Arsip mengandung jalur direktori tidak aman (Zip-Slip) dan ditolak.');
        }
    }

    private static function readBytes(string $path, int $length): string
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return '';
        }

        $bytes = fread($handle, $length);
        fclose($handle);

        return is_string($bytes) ? $bytes : '';
    }

    private static function fail(string $fieldName, string $message): never
    {
        throw ValidationException::withMessages([$fieldName => $message]);
    }
}
