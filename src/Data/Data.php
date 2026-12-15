<?php

namespace FredBradley\AssetBank\Data;

use BackedEnum;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use DateTimeInterface;
use FredBradley\AssetBank\Support\Url;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use JsonSerializable;
use ReflectionClass;
use ReflectionEnum;
use ReflectionNamedType;
use ReflectionParameter;

/**
 * An object as Asset Bank sends it: an asset, a user, a folder, an attribute.
 *
 * Properties carry Asset Bank's own camelCase names and types (emailAddress, accessLevelIds, isAdmin), so from() and
 * toArray() need no mapping, apart from the few names that aren't PHP identifiers (ALIASES). Asset Bank adds fields
 * over time, and the cloud and legacy APIs send different ones for the same object, so every property is nullable
 * and a model keeps the fields it has no property for in $extra, sending them back at the top level. That matters
 * for updates: Asset Bank's PUT endpoints expect the whole representation back, as GET gave it, with the fields you
 * want changed.
 *
 * Most objects carry a url: their own resource URL, which AssetBank::follow() fetches and urlId() reads the id from.
 */
abstract readonly class Data implements JsonSerializable
{
    /**
     * Property name => the Asset Bank key it stands for, for keys that aren't PHP identifiers.
     *
     * @var array<string, string>
     */
    protected const ALIASES = [];

    /**
     * Whether fields the model has no property for are kept in $extra.
     */
    protected const EXTRA = true;

    /**
     * How dates are sent back to Asset Bank: ISO 8601.
     */
    protected const DATE_FORMAT = DateTimeInterface::ATOM;

    /**
     * The model class of each list property, keyed by property name.
     *
     * @var array<string, class-string<Data>>
     */
    protected const LISTS = [];

    /**
     * The properties that hold a secret (an OAuth2 token), which toArray() and json_encode() leave out unless asked
     * for them, so a model that is logged or returned from a route does not carry them.
     *
     * @var list<string>
     */
    protected const HIDDEN = [];

    /**
     * A model from an object as Asset Bank sends it. Every key is kept (the unknown ones in $extra), so this is for
     * Asset Bank's own objects, not for request input: build a model from user input with its constructor.
     *
     * @param  array<string, mixed>  $attributes  The decoded JSON object.
     *
     * @throws InvalidArgumentException When a required (non-nullable, no default) property has no value.
     */
    public static function from(array $attributes): static
    {
        $arguments = [];
        $known = [];

        foreach (self::parameters(static::class) as $parameter) {
            $name = $parameter->getName();

            if ($name === 'extra' && static::EXTRA) {
                continue;
            }

            $key = static::ALIASES[$name] ?? $name;
            $known[$key] = true;
            $value = static::cast($parameter, $attributes[$key] ?? null);

            if ($value === null && ! $parameter->isDefaultValueAvailable() && ! $parameter->allowsNull()) {
                throw new InvalidArgumentException(class_basename(static::class).' needs a value for "'.$key.'".');
            }

            if ($value !== null || ! $parameter->isDefaultValueAvailable()) {
                $arguments[$name] = $value;
            }
        }

        if (static::EXTRA) {
            $arguments['extra'] = array_diff_key($attributes, $known);
        }

        return self::reflect(static::class)->newInstanceArgs($arguments);
    }

    /**
     * A Collection of models from a list of objects as Asset Bank sends them.
     *
     * @param  iterable<array<string, mixed>>|null  $items
     * @return Collection<int, static>
     */
    public static function collect(?iterable $items): Collection
    {
        return collect($items ?? [])->map(fn (array $item) => static::from($item))->values();
    }

    /**
     * The object as Asset Bank would send it: its own keys, without what is null and without its secrets (HIDDEN)
     * unless $withHidden. A declared property wins over a field of the same name in $extra. This is the body to PUT
     * back to update the object.
     *
     * @param  bool  $withHidden  Include the HIDDEN properties too.
     * @return array<string, mixed>
     */
    public function toArray(bool $withHidden = false): array
    {
        $values = get_object_vars($this);
        $extra = [];

        if (static::EXTRA) {
            $extra = is_array($values['extra'] ?? null) ? $values['extra'] : [];
            unset($values['extra']);
        }

        $result = [];

        foreach ($values as $name => $value) {
            $serialised = static::serialise($value);

            if ($serialised === null) {
                continue;
            }

            if (! $withHidden && in_array($name, static::HIDDEN, true)) {
                continue;
            }

            $result[static::ALIASES[$name] ?? $name] = $serialised;
        }

        return [...$extra, ...$result];
    }

    /**
     * A copy of the model with some of its values replaced: the usual way to change an object, as in
     * $assets->update($id, $asset->with(['submitted' => true])). Keys are Asset Bank's; unknown keys go to $extra.
     *
     * @param  array<string, mixed>  $changes
     */
    public function with(array $changes): static
    {
        return static::from([...$this->toArray(true), ...$changes]);
    }

    /**
     * The hidden properties' names, for a caller that must know what toArray() left out.
     *
     * @return list<string>
     */
    public static function hidden(): array
    {
        return static::HIDDEN;
    }

    /**
     * The id at the end of the object's resource URL (…/rest/assets/464 gives 464), or null when it has no url or
     * the URL doesn't end in a number.
     */
    public function urlId(): ?int
    {
        $url = get_object_vars($this)['url'] ?? null;

        return is_string($url) ? Url::id($url) : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * A model's constructor parameters, read once per class. (A readonly class can't have static properties, so the
     * cache is a static variable.)
     *
     * @param  class-string<self>  $class
     * @return list<ReflectionParameter>
     */
    private static function parameters(string $class): array
    {
        static $parameters = [];

        return $parameters[$class] ??= self::reflect($class)->getConstructor()?->getParameters() ?? [];
    }

    /**
     * @template TModel of self
     *
     * @param  class-string<TModel>  $class
     * @return ReflectionClass<TModel>
     */
    private static function reflect(string $class): ReflectionClass
    {
        static $classes = [];

        return $classes[$class] ??= new ReflectionClass($class);
    }

    /**
     * A value from Asset Bank as the property's type: numbers from numeric strings (Asset Bank sends ids as both),
     * booleans from "true"/"false", models from objects, Collections of LISTS models from lists, enums from their
     * values and dates from timestamps or date strings. A value that can't be read as the type becomes null.
     */
    protected static function cast(ReflectionParameter $parameter, mixed $value): mixed
    {
        $type = $parameter->getType();
        $typeName = $type instanceof ReflectionNamedType ? $type->getName() : 'mixed';

        if ($typeName === Collection::class) {
            $class = static::LISTS[$parameter->getName()] ?? null;

            return is_iterable($value) ? collect($value)->map(fn (mixed $item) => $class && is_array($item) ? $class::from($item) : $item)->values() : null;
        }

        if ($value === null) {
            return null;
        }

        return match (true) {
            $typeName === 'int' => is_numeric($value) ? (int) $value : null,
            $typeName === 'float' => is_numeric($value) ? (float) $value : null,
            $typeName === 'bool' => is_bool($value) ? $value : filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
            $typeName === 'string' => is_scalar($value) ? (string) $value : null,
            $typeName === 'array' => is_array($value) ? $value : null,
            $typeName === CarbonImmutable::class => static::date($value),
            is_subclass_of($typeName, BackedEnum::class) => static::enum($typeName, $value),
            is_subclass_of($typeName, self::class) => is_array($value) ? $typeName::from($value) : null,
            default => $value,
        };
    }

    /**
     * A date as Asset Bank sends it: a timestamp in milliseconds (dateLastModifiedTimestamp) or seconds, an ISO 8601
     * string, or the dd/mm/yyyy hh:mm:ss its attribute values use. Zero and an empty string mean no date.
     */
    protected static function date(mixed $value): ?CarbonImmutable
    {
        if (is_int($value) || is_float($value) || (is_string($value) && ctype_digit($value))) {
            $timestamp = (int) $value;

            return match (true) {
                $timestamp === 0 => null,
                $timestamp >= 100_000_000_000 => CarbonImmutable::createFromTimestampMs($timestamp),
                default => CarbonImmutable::createFromTimestamp($timestamp),
            };
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        if (preg_match('#^\d{2}/\d{2}/\d{4}( \d{2}:\d{2}(:\d{2})?)?$#', trim($value))) {
            foreach (['d/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y'] as $format) {
                try {
                    $date = CarbonImmutable::createFromFormat('!'.$format, trim($value));
                } catch (InvalidFormatException) {
                    $date = null;
                }

                if ($date instanceof CarbonImmutable) {
                    return $date;
                }
            }
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (InvalidFormatException) {
            return null;
        }
    }

    /**
     * An enum case from Asset Bank's value (an integer-backed enum takes "3" as 3), or null for a value the enum
     * has no case for.
     *
     * @param  class-string<BackedEnum>  $enum
     */
    protected static function enum(string $enum, mixed $value): ?BackedEnum
    {
        if (! is_scalar($value)) {
            return null;
        }

        $integerBacked = (new ReflectionEnum($enum))->getBackingType()?->getName() === 'int';

        if ($integerBacked) {
            return is_numeric($value) ? $enum::tryFrom((int) $value) : null;
        }

        return $enum::tryFrom((string) $value);
    }

    /**
     * A property's value as Asset Bank takes it back.
     */
    protected static function serialise(mixed $value): mixed
    {
        return match (true) {
            $value instanceof self => $value->toArray(),
            $value instanceof Collection => $value->map(fn (mixed $item) => static::serialise($item))->values()->all(),
            $value instanceof DateTimeInterface => $value->format(static::DATE_FORMAT),
            $value instanceof BackedEnum => $value->value,
            default => $value,
        };
    }
}
