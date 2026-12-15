<?php

namespace FredBradley\AssetBank\Data;

use FredBradley\AssetBank\Support\Url;

/**
 * Where Asset Bank put something it created or looked up: the resource URL from the Location header of its 201
 * Created (a new asset, user, folder, lightbox, temp chunked file…) or 303 See Other.
 *
 *     $created = AssetBank::assets()->create([5]);
 *     $created->id();          // 465
 *     $created->url;           // https://…/rest/assets/465
 */
readonly class CreatedResource extends Data
{
    /**
     * @param  string|null  $url  The new resource's URL.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $url = null,
        public array $extra = [],
    ) {}

    /**
     * The id at the end of the URL (465 for …/rest/assets/465), or null when it isn't a number.
     */
    public function id(): ?int
    {
        return $this->urlId();
    }

    /**
     * The last segment of the URL whatever it is: the id, or a temp chunked file's identifier (a UUID).
     */
    public function identifier(): ?string
    {
        return $this->url !== null ? Url::lastSegment($this->url) : null;
    }
}
