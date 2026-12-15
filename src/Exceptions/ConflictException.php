<?php

namespace FredBradley\AssetBank\Exceptions;

use FredBradley\AssetBank\AssetBankApiException;

/**
 * Asset Bank answered 409 Conflict: what you tried to create already exists, such as a lightbox with the same name for
 * the same user.
 */
class ConflictException extends AssetBankApiException {}
