<?php

namespace FredBradley\AssetBank\Legacy;

use FredBradley\AssetBank\AssetBankConnector;
use FredBradley\AssetBank\Enums\Variant;
use FredBradley\AssetBank\Legacy\Resources\HasResources;

/**
 * The connection to an on-premise (legacy) Asset Bank running REST API v1.3.1 (Asset Bank 3.1491 and its
 * neighbours), with a resource for every part of that API.
 *
 * The legacy API has no credentials. Asset Bank gives full administrator access to the IP addresses allow-listed in
 * its settings and none to anyone else, so the server this runs on must be on that list. Requests send no
 * Authorization header.
 *
 * The legacy API is smaller than the cloud's: it has no folder (access level) management, asset types, categories,
 * keywords, conversions or pending approvals, and a lightbox can only be read. It has asset checkout, which the cloud
 * lacks. See docs/DIFFERENCES.md.
 *
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf The legacy API's documentation.
 */
class LegacyConnector extends AssetBankConnector
{
    use HasResources;

    /**
     * @param  string  $url  The server's address with its context path, as in http://assetbank.example.internal:8080/asset-bank.
     * @param  float  $rateLimit  The most requests a second to send; 0 (the default) for no limit.
     */
    public function __construct(string $url, float $rateLimit = 0)
    {
        parent::__construct($url, $rateLimit);
    }

    public function variant(): Variant
    {
        return Variant::Legacy;
    }

    public function identity(): string
    {
        return hash('sha256', $this->url.'|ip');
    }
}
