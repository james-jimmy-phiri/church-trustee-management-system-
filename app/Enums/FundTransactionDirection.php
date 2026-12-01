<?php

namespace App\Enums;

enum FundTransactionDirection: string
{
    case Credit = 'credit';
    case Debit = 'debit';
}
