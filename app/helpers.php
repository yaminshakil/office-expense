<?php

use Illuminate\Support\Facades\App;

if (! function_exists('num')) {
    /**
     * Show a number in the current language (Bangla digits when the app is
     * in Bangla). With $decimals the value is also rounded and grouped.
     * Only for display: never use it for input values, URLs or file names.
     */
    function num($value, ?int $decimals = null): string
    {
        $text = $decimals === null ? (string) $value : number_format((float) $value, $decimals);

        return App::getLocale() === 'bn'
            ? strtr($text, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'])
            : $text;
    }
}

if (! function_exists('taka')) {
    /**
     * Format an amount as Bangladeshi Taka, e.g. ৳ 1,25,000.00
     */
    function taka($amount, bool $symbol = true): string
    {
        $amount = (float) $amount;
        $negative = $amount < 0;
        [$int, $dec] = explode('.', number_format(abs($amount), 2, '.', ''));

        // South Asian grouping: last 3 digits, then groups of 2.
        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = substr($int, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest.','.$last3;
        }

        return ($negative ? '-' : '').($symbol ? '৳ ' : '').num($int.'.'.$dec);
    }
}

if (! function_exists('t_name')) {
    /**
     * Translate a name that comes from the database (e.g. the default expense
     * types). Names the office typed itself have no translation and stay as is.
     */
    function t_name(?string $name): string
    {
        if ($name === null || $name === '') {
            return '';
        }

        // A name like "auth" matches a whole language file and returns an array.
        $translated = __($name);

        return is_string($translated) ? $translated : $name;
    }
}

if (! function_exists('in_locale')) {
    /** Run $callback with the app in another language, then switch back. */
    function in_locale(string $locale, callable $callback): mixed
    {
        $original = App::getLocale();
        App::setLocale($locale);

        try {
            return $callback();
        } finally {
            App::setLocale($original);
        }
    }
}
