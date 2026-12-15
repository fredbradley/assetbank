<?php

namespace FredBradley\AssetBank\Enums;

/**
 * What kind of field an attribute is: its typeId.
 *
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf p.15
 */
enum AttributeType: int
{
    /** A system attribute that cannot be edited: categories, access levels, the file and the like. */
    case System = 0;

    /** A long text field. */
    case TextField = 1;

    /** A long text area. */
    case TextArea = 2;

    /** A date picker. */
    case Date = 3;

    /** A dropdown list (a list attribute). */
    case Dropdown = 4;

    /** A checkbox list (a list attribute). */
    case Checklist = 5;

    /** An option list (a list attribute). */
    case OptionList = 6;

    /** A keyword picker. */
    case KeywordPicker = 7;

    /** A date and time picker. */
    case DateTime = 8;

    /** A hyperlink. */
    case Hyperlink = 9;

    /** A group heading, which holds no value. */
    case GroupHeading = 10;

    /** A number Asset Bank increments for each asset. */
    case Autoincrement = 11;

    /** A value from an external dictionary. */
    case ExternalDictionary = 12;

    /** A button that looks data up. */
    case DataLookupButton = 13;

    /** A short text field. */
    case TextFieldShort = 14;

    /** A short text area. */
    case TextAreaShort = 15;

    /** A number. */
    case Numeric = 16;

    /** A spatial area (a map). */
    case SpatialArea = 17;

    /** A file. */
    case File = 18;

    /**
     * Whether the attribute's values come from a fixed list (GET /attributes/{id}/list-attribute-values).
     */
    public function isList(): bool
    {
        return in_array($this, [self::Dropdown, self::Checklist, self::OptionList], true);
    }

    /**
     * Whether the attribute holds a date, with or without a time.
     */
    public function isDate(): bool
    {
        return $this === self::Date || $this === self::DateTime;
    }
}
