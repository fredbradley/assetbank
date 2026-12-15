<?php

namespace FredBradley\AssetBank\Enums;

/**
 * The two kinds of Asset Bank the package talks to.
 */
enum Variant: string
{
    /** Asset Bank's hosted service: the current REST API, with OAuth2, rate-limited to 2 requests a second. */
    case Cloud = 'cloud';

    /** An on-premise Asset Bank running REST API v1.3.1 (Asset Bank 3.1491 and similar), allow-listed by IP. */
    case Legacy = 'legacy';
}
