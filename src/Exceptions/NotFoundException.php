<?php

namespace FredBradley\AssetBank\Exceptions;

use FredBradley\AssetBank\AssetBankApiException;

/**
 * Asset Bank answered 404 Not Found: there is no such asset, user, folder or other object, or the user the request
 * acts as may not see it.
 */
class NotFoundException extends AssetBankApiException {}
