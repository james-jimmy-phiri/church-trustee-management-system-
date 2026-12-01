<?php

namespace App\Support;

class Money
{
    public static function format(float|string|null $amount): string
    {
        return config('church.currency', 'MWK').' '.number_format((float) $amount, 2);
    }
}
