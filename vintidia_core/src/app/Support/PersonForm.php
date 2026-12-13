<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The person fields shared by Users → Add/Edit and Your account: name, email, phone, WhatsApp, address. */
class PersonForm
{
    /** @return array<string, mixed> */
    public static function rules(User $u): array
    {
        $country = ['nullable', 'string', 'size:2', fn ($a, $v, $fail) => Countries::exists($v) ? null : $fail(__('Choose a country from the list.'))];
        return [
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['nullable', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($u->id)],
            'phone_country' => $country,
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\s().\-\/]+$/'],
            'whatsapp_country' => $country,
            'whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\s().\-\/]+$/'],
            'country' => $country,
            'region' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'postal_code' => ['nullable', 'string', 'max:16'],
            'address_line1' => ['nullable', 'string', 'max:120'],
            'address_line2' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return ['phone.regex' => __('Use only numbers, spaces and + - ( ).'), 'whatsapp.regex' => __('Use only numbers, spaces and + - ( ).')];
    }

    /** Checks the phone numbers for their country and puts everything on the user (not saved yet). */
    public static function fill(User $u, array $d): void
    {
        $numbers = [];
        foreach (['phone', 'whatsapp'] as $k) {
            $typed = trim((string) ($d[$k] ?? ''));
            if ($typed === '') { $numbers[$k] = null; $numbers[$k.'_country'] = null; continue; }
            $country = $d[$k.'_country'] ?? null;
            if (! $country && ! str_starts_with($typed, '+')) throw ValidationException::withMessages([$k.'_country' => __('Choose the country of this number.')]);
            $ok = Countries::phone($typed, $country);
            if (! $ok) throw ValidationException::withMessages([$k => $country
                ? __('This is not a valid number for :country.', ['country' => Countries::name($country)])
                : __('This is not a valid phone number.')]);
            $numbers[$k] = $ok['e164'];
            $numbers[$k.'_country'] = $ok['country'];
        }
        $first = trim($d['first_name']);
        $last = trim((string) ($d['last_name'] ?? ''));
        $u->forceFill([
            'first_name' => $first, 'last_name' => $last, 'name' => trim($first.' '.$last), 'email' => $d['email'],
            ...$numbers,
            'country' => $d['country'] ?? null,
            'region' => self::clean($d['region'] ?? null), 'city' => self::clean($d['city'] ?? null),
            'postal_code' => self::clean($d['postal_code'] ?? null),
            'address_line1' => self::clean($d['address_line1'] ?? null), 'address_line2' => self::clean($d['address_line2'] ?? null),
        ]);
    }

    private static function clean(?string $v): ?string
    {
        $v = trim((string) $v);
        return $v === '' ? null : $v;
    }
}
