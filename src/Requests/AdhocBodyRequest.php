<?php

namespace FredBradley\AssetBank\Requests;

use JsonSerializable;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Traits\Body\HasJsonBody;

/**
 * As AdhocRequest, with a JSON body: a POST or PUT to any path or URL on the Asset Bank.
 */
class AdhocBodyRequest extends AdhocRequest implements HasBody
{
    use HasJsonBody;

    /**
     * @param  Method  $method  The HTTP method.
     * @param  string  $path  A path below /rest, or a full URL on the same Asset Bank.
     * @param  array<mixed>|JsonSerializable  $fields  The JSON body.
     * @param  array<string, mixed>  $query  Query parameters.
     */
    public function __construct(Method $method, string $path, protected array|JsonSerializable $fields = [], array $query = [])
    {
        parent::__construct($method, $path, $query);
    }

    /**
     * @return array<mixed>
     */
    protected function defaultBody(): array
    {
        return $this->fields instanceof JsonSerializable ? (array) $this->fields->jsonSerialize() : $this->fields;
    }
}
