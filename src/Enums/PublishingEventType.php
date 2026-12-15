<?php

namespace FredBradley\AssetBank\Enums;

/**
 * What a publishing action did to an asset's file.
 */
enum PublishingEventType: string
{
    /** The file was published. */
    case Publish = 'PUBLISH';

    /** The file was unpublished. */
    case Unpublish = 'UNPUBLISH';
}
