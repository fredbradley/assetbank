<?php

namespace FredBradley\AssetBank\Support;

use InvalidArgumentException;

/**
 * Writes the parts of a request path safely. A value that goes in the path (an asset id, a temp chunked file's
 * identifier) is encoded, and one that would change which endpoint is called is refused: '', '.' and '..', or
 * anything with a '/', '?' or '#'.
 */
final class Path
{
    /**
     * One segment of a path: an id or an identifier.
     *
     * @param  string|int  $value  The id, as given.
     *
     * @throws InvalidArgumentException When the value is empty or would change the path.
     */
    public static function segment(string|int $value): string
    {
        $value = (string) $value;

        if (trim($value) === '' || $value === '.' || $value === '..' || strpbrk($value, '/?#\\') !== false) {
            throw new InvalidArgumentException('"'.$value.'" cannot be used in an Asset Bank request path.');
        }

        return rawurlencode($value);
    }
}
