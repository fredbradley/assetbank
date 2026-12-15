<?php

namespace FredBradley\AssetBank\Exceptions;

use FredBradley\AssetBank\AssetBankApiException;

/**
 * Asset Bank answered 400 Bad Request (or 405, 406, 411, 413, 415 or 422): the request is not one it accepts, such as
 * creating an asset without a folder, deleting a folder that still holds assets, or un-submitting a submitted asset.
 */
class InvalidRequestException extends AssetBankApiException {}
