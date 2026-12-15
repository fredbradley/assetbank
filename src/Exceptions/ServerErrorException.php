<?php

namespace FredBradley\AssetBank\Exceptions;

use FredBradley\AssetBank\AssetBankApiException;

/**
 * Asset Bank failed on its side (5xx) or timed out (408), or answered with something that is not the JSON it
 * documents, such as a proxy's maintenance page.
 */
class ServerErrorException extends AssetBankApiException {}
