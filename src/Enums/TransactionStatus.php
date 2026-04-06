<?php

namespace Numanrki\BankAlfalah\Enums;

/**
 * Transaction status values returned by Bank Alfalah IPN.
 */
enum TransactionStatus: string
{
    case Paid         = 'Paid';
    case Failed       = 'Failed';
    case SessionEnded = 'SessionEnded';

    public function isPaid(): bool
    {
        return $this === self::Paid;
    }

    public function isFailed(): bool
    {
        return $this === self::Failed;
    }
}
