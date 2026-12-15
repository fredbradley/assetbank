<?php

namespace FredBradley\AssetBank\Exceptions;

use FredBradley\AssetBank\AssetBankApiException;

/**
 * Asset Bank answered 429 Too Many Requests: more than its limit of requests a second (2 for a hosted Asset Bank,
 * shared by every integration) arrived. Retries with backoff are on by default (assetbank.retries); this is thrown
 * once they have run out.
 */
class RateLimitedException extends AssetBankApiException {}
