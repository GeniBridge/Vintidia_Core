<?php

namespace App\Support;

use App\Models\Country;
use App\Models\ProjectCountry;

/** Tax, payment methods and company details for a project in a country: project → country → default. */
class Markets
{
    public const LANGS = ['en' => 'English', 'ar' => 'العربية', 'it' => 'Italiano'];
    public const PARTS = ['taxes' => 'Tax', 'payments' => 'Payment methods', 'company' => 'Company details'];
    public const PERMS = ['taxes' => 'countries.tax', 'payments' => 'countries.payments', 'company' => 'countries.company'];
    public const METHODS = ['card' => 'Bank card', 'bank' => 'Bank transfer', 'wallet' => 'Mobile wallet', 'cash' => 'Cash', 'online' => 'Online provider', 'other' => 'Other'];
    public const COMPANY = ['nameEn' => '', 'nameAr' => '', 'commercialRegistration' => '', 'taxRegistration' => '', 'issuedCapital' => ['en' => '', 'ar' => ''], 'registeredOffice' => ['en' => '', 'ar' => ''], 'email' => '', 'phone' => ''];

    public static function resolve(?string $project, ?string $code): array
    {
        $default = Country::fallback();
        $country = $code ? Country::where('code', strtoupper($code))->where('is_active', true)->where('is_default', false)->first() : null;
        $own = $project && $country ? ProjectCountry::where('country_id', $country->id)->where('is_active', true)->whereHas('project', fn ($q) => $q->where('slug', $project))->first() : null;
        $out = ['country' => ($country ?? $default)?->code, 'currency' => $country?->currency ?: $default?->currency, 'timezone' => $country?->timezone ?: $default?->timezone, 'languages' => $country?->languages ?: ($default?->languages ?? []), 'source' => []];
        foreach (array_keys(self::PARTS) as $p) {
            [$src, $v] = match (true) {
                $own && ! $own->{"{$p}_inherit"} => ['project', $own->$p],
                $country && ! $country->{"{$p}_inherit"} => ['country', $country->$p],
                default => ['default', $default?->$p],
            };
            $out['source'][$p] = $src;
            $out[$p] = $p === 'payments' ? array_values(array_filter($v ?? [], fn ($m) => $m['on'] ?? false)) : ($v ?? []);
        }
        return $out;
    }

    /** ISO country codes with English names. */
    public static function countries(): array
    {
        static $all = null;
        if ($all !== null) return $all;
        $all = [];
        foreach (\ResourceBundle::create('en', 'ICUDATA-region')->get('Countries') as $c => $n) if (preg_match('/^[A-Z]{2}$/', $c) && ! in_array($c, ['EU', 'EZ', 'QO', 'UN', 'XA', 'XB', 'ZZ', 'AC', 'CP', 'CQ', 'DG', 'EA', 'IC', 'TA'])) $all[$c] = $n;
        asort($all);
        return $all;
    }

    public static function currencies(): array
    {
        static $all = null;
        if ($all !== null) return $all;
        $all = [];
        foreach (\ResourceBundle::getLocales('') as $l) { $c = (new \NumberFormatter($l, \NumberFormatter::CURRENCY))->getTextAttribute(\NumberFormatter::CURRENCY_CODE); if (preg_match('/^[A-Z]{3}$/', (string) $c) && $c !== 'XXX') $all[$c] = $c; }
        ksort($all);
        return $all;
    }
}
