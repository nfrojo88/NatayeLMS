<?php

namespace App\Domains\Localization;

use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;

/**
 * The interface languages and how one is chosen: the user's own choice,
 * then the choice made before signing in, then the school's default, then
 * English. Translations live in lang/am.json and lang/am/*.php.
 */
class Locales
{
    public const SESSION_KEY = 'locale';

    /** @var array<string, string> code => name in that language */
    public const SUPPORTED = [
        'en' => 'English',
        'am' => 'አማርኛ',
    ];

    public static function isSupported(?string $code): bool
    {
        return $code !== null && array_key_exists($code, self::SUPPORTED);
    }

    public static function apply(string $code): void
    {
        $code = self::isSupported($code) ? $code : config('app.fallback_locale');

        App::setLocale($code);
        Carbon::setLocale($code);
    }

    public static function resolve(?User $user, ?string $sessionChoice, ?School $school = null): string
    {
        foreach ([$user?->locale, $sessionChoice, $school?->setting('default_locale')] as $choice) {
            if (self::isSupported($choice)) {
                return $choice;
            }
        }

        return config('app.locale');
    }

    /**
     * The best supported match for an Accept-Language header.
     */
    public static function fromHeader(?string $header): ?string
    {
        foreach (explode(',', (string) $header) as $part) {
            $code = strtolower(substr(trim(explode(';', $part)[0]), 0, 2));

            if (self::isSupported($code)) {
                return $code;
            }
        }

        return null;
    }
}
