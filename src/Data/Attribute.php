<?php

namespace FredBradley\AssetBank\Data;

use FredBradley\AssetBank\Enums\AttributeType;

/**
 * An attribute: a field of asset metadata, from GET /attributes/{id} (and a display attribute group).
 *
 * typeId says what kind of field it is (AttributeType: text, date picker, dropdown, keyword picker…). A list attribute
 * (dropdown, checkbox list, option list) has listValuesUrl, a keyword picker has keywordsUrl (the cloud). An attribute
 * with a staticName is a system attribute and cannot be edited.
 */
readonly class Attribute extends Data
{
    /**
     * @param  int|null  $id  The attribute's id.
     * @param  string|null  $label  Its name, as the front end shows it.
     * @param  string|null  $staticName  A system attribute's fixed name (title, dateAdded…); such an attribute cannot be edited.
     * @param  int|null  $typeId  What kind of field it is: see AttributeType.
     * @param  string|null  $url  Its resource URL.
     * @param  string|null  $listValuesUrl  Where a list attribute's allowed values are.
     * @param  string|null  $keywordsUrl  Where a keyword picker's keywords are (the cloud).
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?int $id = null,
        public ?string $label = null,
        public ?string $staticName = null,
        public ?int $typeId = null,
        public ?string $url = null,
        public ?string $listValuesUrl = null,
        public ?string $keywordsUrl = null,
        public array $extra = [],
    ) {}

    /**
     * What kind of field the attribute is. (A display attribute group in the legacy API sends the type as "type".)
     */
    public function type(): ?AttributeType
    {
        $type = $this->typeId ?? $this->extra['type'] ?? null;

        return is_numeric($type) ? AttributeType::tryFrom((int) $type) : null;
    }

    /**
     * Whether the attribute is a system attribute, which cannot be edited.
     */
    public function isSystem(): bool
    {
        return $this->staticName !== null && $this->staticName !== '';
    }
}
