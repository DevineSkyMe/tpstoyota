<?php

namespace App\Support;

/**
 * Guards user-supplied link targets so they can never carry a script scheme
 * (javascript:, data:, vbscript: ...) into an <a href>.
 */
class SafeUrl
{
    /**
     * Only absolute http(s) URLs or scheme-less relative paths are acceptable.
     */
    public static function isSafe(?string $url): bool
    {
        if ($url === null || $url === '') {
            return true;
        }

        // Control characters, whitespace, quotes and angle brackets never belong in a stored link.
        if (preg_match('/[\x00-\x20\x7F"\'<>\\\\`]/', $url) === 1) {
            return false;
        }

        if (str_starts_with($url, '//')) {
            return false;
        }

        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url) === 1) {
            return preg_match('#^https?://[^/]#i', $url) === 1 && filter_var($url, FILTER_VALIDATE_URL) !== false;
        }

        return true;
    }

    /**
     * Value that is always safe to print inside href="...".
     */
    public static function href(?string $url): string
    {
        return $url !== null && $url !== '' && self::isSafe($url) ? $url : '#';
    }
}
