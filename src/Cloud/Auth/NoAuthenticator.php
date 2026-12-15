<?php

namespace FredBradley\AssetBank\Cloud\Auth;

use Saloon\Contracts\Authenticator;
use Saloon\Http\PendingRequest;

/**
 * Sends a request with no Authorization header, whatever the connector holds: for the token endpoint, which takes the
 * client's credentials in its body.
 */
final class NoAuthenticator implements Authenticator
{
    public function set(PendingRequest $pendingRequest): void {}
}
