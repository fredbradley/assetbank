<?php

namespace FredBradley\AssetBank;

use FredBradley\AssetBank\Exceptions\ConflictException;
use FredBradley\AssetBank\Exceptions\FailedException;
use FredBradley\AssetBank\Exceptions\ForbiddenException;
use FredBradley\AssetBank\Exceptions\InvalidRequestException;
use FredBradley\AssetBank\Exceptions\NotFoundException;
use FredBradley\AssetBank\Exceptions\RateLimitedException;
use FredBradley\AssetBank\Exceptions\ServerErrorException;
use FredBradley\AssetBank\Exceptions\UnauthorizedException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Response;

/**
 * An error Asset Bank answered with. Every exception the package throws for an answer from Asset Bank is one of
 * these (or a subclass for a status a caller may want to handle on its own: NotFoundException, ConflictException and
 * so on), so catching AssetBankApiException catches them all.
 *
 * Asset Bank explains most failures in a plain-text body ("You must supply some access levels to put the asset in
 * when creating an asset."), its OAuth2 server in JSON ({"error": "invalid_client", "error_description": "…"}) and
 * its servlet container in an HTML page. The message carries whichever it sent, cleaned up and shortened.
 *
 * @see AssetBankApiException::fromResponse() for which subclass each status becomes.
 */
class AssetBankApiException extends RequestException
{
    /**
     * @param  Response  $response  The response Asset Bank sent; getResponse() returns it.
     * @param  string|null  $message  A message of the caller's; by default one is made from the response.
     */
    public function __construct(Response $response, ?string $message = null)
    {
        parent::__construct($response, $message ?? $this->describe($response));
    }

    /**
     * The exception for Asset Bank's answer: a subclass for each kind of error a caller may handle differently.
     *
     *  - 401: UnauthorizedException
     *  - 403: ForbiddenException
     *  - 404: NotFoundException
     *  - 409: ConflictException
     *  - 429: RateLimitedException
     *  - 400, 405, 406, 411, 413, 415, 422: InvalidRequestException
     *  - 408 and 5xx: ServerErrorException
     *  - a successful status that lacked what was needed: FailedException
     *
     * @param  Response  $response  The response to describe.
     */
    public static function fromResponse(Response $response): self
    {
        $status = $response->status();

        return match (true) {
            $response->successful() => new FailedException($response),
            $status === 401 => new UnauthorizedException($response),
            $status === 403 => new ForbiddenException($response),
            $status === 404 => new NotFoundException($response),
            $status === 409 => new ConflictException($response),
            $status === 429 => new RateLimitedException($response),
            in_array($status, [400, 405, 406, 411, 413, 415, 422], true) => new InvalidRequestException($response),
            $status === 408 || $response->serverError() => new ServerErrorException($response),
            default => new self($response),
        };
    }

    /**
     * Asset Bank's own explanation of the failure, when it gave one: the plain-text body, or the message of a JSON
     * error. Null for an empty body or an HTML page.
     */
    public function errorMessage(): ?string
    {
        return self::messageIn($this->getResponse());
    }

    /**
     * The message: the status, the request's method and path, and why, as in "Asset Bank responded 400 to POST
     * /assetbank-example/rest/assets: You must supply some access levels…".
     */
    protected function describe(Response $response): string
    {
        $text = 'Asset Bank responded '.$response->status().' to '.self::requestLine($response);
        $page = self::htmlTitle($response);

        if ($page !== null) {
            return $text.' with an HTML '.($response->successful() ? 'page instead of JSON' : 'error page').($page !== '' ? " ('$page')" : '');
        }

        $message = self::messageIn($response);

        return $text.($message !== null ? ": $message" : '');
    }

    /**
     * The failed request's method and path, without its query string (which may carry a signed URL's key or an
     * OAuth2 secret).
     */
    protected static function requestLine(Response $response): string
    {
        $pendingRequest = $response->getPendingRequest();

        return $pendingRequest->getMethod()->value.' '.(parse_url($pendingRequest->getUrl(), PHP_URL_PATH) ?: '/');
    }

    /**
     * The title of an HTML error page ('' when it has none), or null when Asset Bank didn't send HTML.
     */
    private static function htmlTitle(Response $response): ?string
    {
        if (! str_contains(strtolower((string) $response->header('Content-Type')), 'html') && ! str_starts_with(ltrim($response->body()), '<')) {
            return null;
        }

        return preg_match('#<title>(.*?)</title>#is', $response->body(), $matches) ? self::clean(html_entity_decode($matches[1])) : '';
    }

    /**
     * What Asset Bank said: a JSON error's message (error_description before error, as OAuth2 sends both), or a
     * plain-text body. Null when it said nothing the package can read.
     */
    private static function messageIn(Response $response): ?string
    {
        $body = trim($response->body());

        if ($body === '' || self::htmlTitle($response) !== null) {
            return null;
        }

        $json = json_decode($body, true);

        if (is_array($json)) {
            if (array_is_list($json)) {
                return null;
            }

            foreach (['error_description', 'message', 'Message', 'error'] as $key) {
                $value = $json[$key] ?? null;

                if (is_scalar($value) && trim((string) $value) !== '') {
                    return rtrim(self::clean((string) $value), '.');
                }
            }

            return null;
        }

        return rtrim(self::clean($body), '.');
    }

    /**
     * Server text fit for a message or a log line: tags and control characters out, one line, at most 200
     * characters.
     */
    private static function clean(string $value): string
    {
        $value = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', strip_tags($value)));

        return mb_strlen($value) > 200 ? mb_substr($value, 0, 197).'...' : $value;
    }
}
