<?php

namespace FredBradley\AssetBank\Exceptions;

use FredBradley\AssetBank\AssetBankApiException;

/**
 * Asset Bank answered with a success status, but not with what the request needed: no Location header for something
 * it said it created, or a body that is not the JSON it documents.
 */
class FailedException extends AssetBankApiException {}
