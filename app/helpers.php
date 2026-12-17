<?php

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

        return ($negative ? '-' : '').($symbol ? '৳ ' : '').$int.'.'.$dec;
    }
}
