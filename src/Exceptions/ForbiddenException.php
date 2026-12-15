<?php

namespace FredBradley\AssetBank\Exceptions;

use FredBradley\AssetBank\AssetBankApiException;

/**
 * Asset Bank answered 403 Forbidden: the credentials are good, but the user they act as may not do this (an upload to
 * a folder they cannot upload to, say), or the server's IP address is not allow-listed.
 */
class ForbiddenException extends AssetBankApiException {}
