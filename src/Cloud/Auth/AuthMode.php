<?php

namespace FredBradley\AssetBank\Cloud\Auth;

/**
 * How a cloud connector's requests are authorised (assetbank.cloud.auth).
 */
enum AuthMode: string
{
    /**
     * The OAuth2 client credentials grant: the application signs in with its client ID and secret and acts as a
     * system administrator. The connector fetches a token before its first request and caches it, encrypted, until
     * a minute before it expires (tokens last 60 minutes).
     */
    case ClientCredentials = 'client_credentials';

    /**
     * The OAuth2 authorization code grant: requests act as an Asset Bank user who signed in through your application
     * and has that user's permissions. Send the user to oauth()->authorizationUrl(), exchange the code Asset Bank
     * sends back with oauth()->exchangeCode(), keep the token, and use withToken($token). The connector refreshes the
     * token when it is about to expire.
     */
    case AuthorizationCode = 'authorization_code';

    /**
     * No credentials: Asset Bank allow-lists your server's IP address (Admin > System > API) and requests act as its
     * "application" user.
     */
    case Ip = 'ip';
}
