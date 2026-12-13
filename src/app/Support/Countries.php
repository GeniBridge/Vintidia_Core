<?php

namespace App\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * Countries for dropdowns and phone numbers.
 * Codes and calling codes come from libphonenumber (Google's data); names come from PHP intl (ICU), in the page language.
 */
class Countries
{
    /** @var array<string, array<string, array{code: string, name: string, dial: string, flag: string}>> */
    private static array $cache = [];

    /** @return array<string, array{code: string, name: string, dial: string, flag: string}> code => country, sorted by name in $locale */
    public static function all(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        if (isset(self::$cache[$locale])) return self::$cache[$locale];
        $util = PhoneNumberUtil::getInstance();
        $names = [];
        foreach ($util->getSupportedRegions() as $code) $names[$code] = \Locale::getDisplayRegion('-'.$code, $locale) ?: $code;
        (new \Collator($locale))->asort($names);
        $out = [];
        foreach ($names as $code => $name) {
            $out[$code] = ['code' => $code, 'name' => $name, 'dial' => '+'.$util->getCountryCodeForRegion($code), 'flag' => self::flag($code)];
        }
        return self::$cache[$locale] = $out;
    }

    public static function name(?string $code, ?string $locale = null): string
    {
        return $code ? (self::all($locale)[$code]['name'] ?? $code) : '';
    }

    public static function exists(?string $code): bool
    {
        return $code !== null && in_array($code, PhoneNumberUtil::getInstance()->getSupportedRegions(), true);
    }

    /** Emoji flag from the two letters (regional indicator symbols). */
    public static function flag(string $code): string
    {
        return implode('', array_map(fn ($c) => mb_chr(0x1F1E6 + ord($c) - 65), str_split(strtoupper($code))));
    }

    /**
     * A phone number typed in a form, with the chosen country.
     * @return array{e164: string, country: string}|null null when it is not a valid number
     */
    public static function phone(string $number, ?string $country): ?array
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            $n = $util->parse($number, $country ?: null);
        } catch (NumberParseException) {
            return null;
        }
        if (! $util->isValidNumber($n)) return null;
        return ['e164' => $util->format($n, PhoneNumberFormat::E164), 'country' => $util->getRegionCodeForNumber($n) ?? $country];
    }

    /** A stored number (+393331234567) shown the way people write it in its country (333 123 4567). */
    public static function national(?string $e164): string
    {
        if (! $e164) return '';
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->format($util->parse($e164), PhoneNumberFormat::NATIONAL);
        } catch (NumberParseException) {
            return $e164;
        }
    }

    /** A stored number shown with its calling code (+39 333 123 4567). */
    public static function international(?string $e164): string
    {
        if (! $e164) return '';
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->format($util->parse($e164), PhoneNumberFormat::INTERNATIONAL);
        } catch (NumberParseException) {
            return $e164;
        }
    }
}
