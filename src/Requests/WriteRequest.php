<?php

namespace FredBradley\AssetBank\Requests;

use JsonSerializable;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Traits\Body\HasJsonBody;

/**
 * A POST or PUT carrying an object as JSON: an array of Asset Bank's field names and values, or a model. Asset
 * Bank's PUT replaces the object with what it is sent (read-only fields are ignored), so send it back whole, as GET
 * gave it, with your changes: $asset->with(['submitted' => true]).
 */
abstract class WriteRequest extends AssetBankRequest implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::PUT;

    protected string $responseShape = self::ONE;

    /** @var array<mixed>|JsonSerializable */
    protected array|JsonSerializable $fields = [];

    /**
     * Set the body and the query string.
     *
     * @param  array<mixed>|JsonSerializable  $body  Asset Bank's field names and values, or a model.
     * @param  array<string, mixed>  $query  Query parameters, such as userId to act as a user.
     */
    protected function setBody(array|JsonSerializable $body, array $query = []): void
    {
        $this->fields = $body;
        $this->setQuery($query);
    }

    /**
     * The JSON body: the fields as given, or a model's fields.
     *
     * @return array<mixed>
     */
    protected function defaultBody(): array
    {
        return $this->fields instanceof JsonSerializable ? (array) $this->fields->jsonSerialize() : $this->fields;
    }
}
