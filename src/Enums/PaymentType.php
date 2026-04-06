<?php

namespace Numanrki\BankAlfalah\Enums;

/**
 * All Bank Alfalah payment method types.
 *
 * These IDs are sent as TransactionTypeId to the SSO endpoint.
 */
enum PaymentType: string
{
    case AlfaWallet       = '1';
    case BankAccount      = '2';
    case CreditDebitCard  = '3';
    case BNPL             = '5';
    case CardOnDelivery   = '6';
    case JazzCash         = '11';
    case RaastQR          = '12';

    /**
     * Human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::AlfaWallet      => 'Alfa Wallet',
            self::BankAccount     => 'Bank Alfalah Account',
            self::CreditDebitCard => 'Credit/Debit Card',
            self::BNPL            => 'Alfa Islamic BNPL',
            self::CardOnDelivery  => 'Card on Delivery',
            self::JazzCash        => 'JazzCash Wallet',
            self::RaastQR         => 'Raast QR',
        };
    }

    /**
     * Get all payment types as value => label array.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        $types = [];
        foreach (self::cases() as $case) {
            $types[$case->value] = $case->label();
        }
        return $types;
    }
}
