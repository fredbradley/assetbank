<?php

namespace FredBradley\AssetBank\Enums;

/**
 * An image's orientation, as an asset search's orientation parameter takes it.
 */
enum Orientation: int
{
    /** Any orientation. */
    case Any = 0;

    /** Wider than it is tall. */
    case Landscape = 1;

    /** Taller than it is wide. */
    case Portrait = 2;

    /** As wide as it is tall. */
    case Square = 3;
}
