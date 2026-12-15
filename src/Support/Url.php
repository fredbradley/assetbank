<?php

namespace FredBradley\AssetBank\Support;

use InvalidArgumentException;

/**
 * Reads the resource URLs Asset Bank hands out. Asset Bank identifies most objects by URL rather than by id (a list
 * of users is a list of URLs, a new asset's address comes back in a Location header, a folder's parent is a URL), and
 * its documentation asks clients to follow those URLs rather than build them.
 */
final class Url
{
    /**
     * The id at the end of a resource URL: 464 for https://example.assetbank.app/assetbank-example/rest/assets/464,
     * 16 for …/rest/users/16/. Null when the last segment isn't a number (a temp chunked file's UUID, say).
     *
     * @param  string  $url  A resource URL.
     */
    public static function id(string $url): ?int
    {
        $segment = self::lastSegment($url);

        return $segment !== null && ctype_digit($segment) ? (int) $segment : null;
    }

    /**
     * The last segment of a resource URL's path, whatever it is: "464", or a temp chunked file's
     * "067e6162-3b6f-4ae2-a171-2470b63dff00".
     *
     * @param  string  $url  A resource URL.
     */
    public static function lastSegment(string $url): ?string
    {
        $path = rtrim((string) parse_url($url, PHP_URL_PATH), '/');
        $segment = $path === '' ? '' : (string) substr($path, (int) strrpos($path, '/') + 1);

        return $segment !== '' ? rawurldecode($segment) : null;
    }

    /**
     * Whether a URL is on the same scheme, host and port as the Asset Bank it is about to be sent to, so that a
     * token or the trust of an allow-listed IP is never sent anywhere else.
     *
     * @param  string  $url  The URL to check.
     * @param  string  $base  The Asset Bank's own URL.
     */
    public static function sameOrigin(string $url, string $base): bool
    {
        $a = parse_url($url);
        $b = parse_url($base);

        if (! is_array($a) || ! is_array($b) || ! isset($a['host'], $b['host'])) {
            return false;
        }

        $port = fn (array $parts): ?int => $parts['port'] ?? match (strtolower($parts['scheme'] ?? '')) {
            'https' => 443,
            'http' => 80,
            default => null,
        };

        return strtolower($a['scheme'] ?? '') === strtolower($b['scheme'] ?? '')
            && strtolower($a['host']) === strtolower($b['host'])
            && $port($a) === $port($b);
    }

    /**
     * A URL Asset Bank gave out, checked to be on its own origin.
     *
     * @param  string  $url  The URL to check.
     * @param  string  $base  The Asset Bank's own URL.
     *
     * @throws InvalidArgumentException When the URL is on another origin.
     */
    public static function assertSameOrigin(string $url, string $base): string
    {
        if (! self::sameOrigin($url, $base)) {
            throw new InvalidArgumentException('"'.$url.'" is not on this Asset Bank ('.$base.'); the package only sends requests to the Asset Bank it is configured for.');
        }

        return $url;
    }
}
