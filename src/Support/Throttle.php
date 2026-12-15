<?php

namespace FredBradley\AssetBank\Support;

use Closure;

/**
 * Spaces requests out so a process never sends more than so many a second to one Asset Bank. A hosted Asset Bank
 * answers at most 2 requests a second (shared by every integration) and refuses the rest with 429 Too Many Requests;
 * waiting a little before sending costs less than being refused and retrying.
 *
 * The spacing is per process and per Asset Bank (connectors to the same URL share it). Other processes and other
 * integrations are not counted, which is why the connector also retries a 429 with backoff.
 */
final class Throttle
{
    /**
     * When the last request to each Asset Bank went, in microseconds, keyed by its URL.
     *
     * @var array<string, float>
     */
    private static array $last = [];

    /**
     * How the throttle waits: usleep by default; tests replace it to record the waits instead.
     *
     * @var (Closure(int): void)|null
     */
    private static ?Closure $sleeper = null;

    /**
     * Wait, if need be, until a request to the Asset Bank at $key may go.
     *
     * @param  string  $key  The Asset Bank's URL.
     * @param  float  $perSecond  The most requests a second; 0 or less never waits.
     */
    public static function wait(string $key, float $perSecond): void
    {
        if ($perSecond <= 0) {
            return;
        }

        $now = microtime(true) * 1_000_000;
        $gap = 1_000_000 / $perSecond;
        $next = (self::$last[$key] ?? 0) + $gap;

        if ($next > $now) {
            (self::$sleeper ?? fn (int $microseconds) => usleep($microseconds))((int) ceil($next - $now));
            $now = $next;
        }

        self::$last[$key] = $now;
    }

    /**
     * Replace how the throttle waits (null puts usleep back), and forget when requests last went.
     *
     * @param  (Closure(int): void)|null  $sleeper  Called with the microseconds to wait.
     */
    public static function sleepUsing(?Closure $sleeper): void
    {
        self::$sleeper = $sleeper;
        self::$last = [];
    }
}
