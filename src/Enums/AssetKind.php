<?php

namespace FredBradley\AssetBank\Enums;

/**
 * The kind of file an asset is (its "type"; not to be confused with an asset type).
 */
enum AssetKind: string
{
    /** A picture, with previews and conversions. */
    case Image = 'Image';

    /** A video, with a preview clip. */
    case Video = 'Video';

    /** A sound recording. */
    case Audio = 'Audio';

    /** Anything else: a document, an archive… */
    case File = 'File';
}
