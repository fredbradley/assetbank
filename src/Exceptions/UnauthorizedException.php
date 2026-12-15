<?php

namespace FredBradley\AssetBank\Exceptions;

use FredBradley\AssetBank\AssetBankApiException;

/**
 * Asset Bank answered 401 Unauthorized: no token, an expired or revoked token, or OAuth2 credentials it does not
 * recognise.
 */
class UnauthorizedException extends AssetBankApiException {}
