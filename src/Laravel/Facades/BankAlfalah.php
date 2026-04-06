<?php

namespace Numanrki\BankAlfalah\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Numanrki\BankAlfalah\BankAlfalah as BankAlfalahGateway;
use Numanrki\BankAlfalah\Response\HandshakeResponse;
use Numanrki\BankAlfalah\Response\IpnResponse;
use Numanrki\BankAlfalah\Transaction;

/**
 * @method static HandshakeResponse handshake(Transaction $transaction)
 * @method static string buildRedirectForm(HandshakeResponse $handshake, Transaction $transaction)
 * @method static string buildRedirectPage(HandshakeResponse $handshake, Transaction $transaction, string $message = 'Redirecting to payment gateway...')
 * @method static IpnResponse checkStatus(string $transactionRef)
 * @method static IpnResponse checkStatusWithRetry(string $transactionRef, int $maxRetries = 3, int $delaySeconds = 3)
 *
 * @see BankAlfalahGateway
 */
class BankAlfalah extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return BankAlfalahGateway::class;
    }
}
