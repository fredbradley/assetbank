<?php

namespace FredBradley\AssetBank\Requests;

use FredBradley\AssetBank\Data\CreatedResource;
use Saloon\Enums\Method;

/**
 * A POST that creates something. Asset Bank answers 201 Created with no body and the new object's resource URL in the
 * Location header, which dto() returns as a CreatedResource (its url and id). Fetch the object itself from there if
 * you need it.
 */
abstract class CreateRequest extends WriteRequest
{
    protected Method $method = Method::POST;

    protected string $responseShape = self::LOCATION;

    protected ?string $dto = CreatedResource::class;
}
