<?php

namespace FredBradley\AssetBank\Requests;

use FredBradley\AssetBank\Data\Data;
use Saloon\Enums\Method;

/**
 * A request to any path or URL on the Asset Bank, for what the package has no request class for, or to follow a URL
 * Asset Bank gave out (a list of users is a list of URLs). The path is relative to the API root (/rest), as
 * "/assets/464", or a full URL on the same Asset Bank. Its answer is decoded JSON (RAW), or the model given.
 */
class AdhocRequest extends AssetBankRequest
{
    /**
     * @param  Method  $method  The HTTP method.
     * @param  string  $path  A path below /rest, or a full URL on the same Asset Bank (checked by the connector).
     * @param  array<string, mixed>  $query  Query parameters.
     * @param  class-string<Data>|null  $model  The model to map the answer to, for one object or a list of them.
     */
    public function __construct(Method $method, protected string $path, array $query = [], ?string $model = null)
    {
        $this->method = $method;
        $this->setQuery($query);
        $this->dto = $model;
        $this->responseShape = $model === null ? self::RAW : self::ONE;
        $this->allowBaseUrlOverride = (bool) preg_match('#^https?://#i', $path);
    }

    public function resolveEndpoint(): string
    {
        return $this->path;
    }

    /**
     * Map a JSON list to a Collection of the model rather than one model.
     */
    public function asList(): static
    {
        $this->responseShape = $this->dto === null ? self::RAW : self::LIST;

        return $this;
    }

    /**
     * Read the answer as text.
     */
    public function asText(): static
    {
        $this->responseShape = self::TEXT;

        return $this;
    }
}
