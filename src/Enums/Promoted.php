<?php

namespace FredBradley\AssetBank\Enums;

/**
 * Which assets an asset search returns by whether they are promoted.
 */
enum Promoted: string
{
    /** Promoted assets only. */
    case Yes = 'true';

    /** Assets that are not promoted only. */
    case No = 'false';

    /** Both. */
    case Both = 'both';
}
