<?php

namespace Numanrki\BankAlfalah\Response;

use Numanrki\BankAlfalah\Enums\TransactionStatus;

/**
 * Typed response from the Bank Alfalah IPN (status check) endpoint.
 */
class IpnResponse
{
    private ?TransactionStatus $status;
    private ?string $transactionRef;
    private array $rawData;

    public function __construct(array $data)
    {
        $this->rawData        = $data;
        $this->transactionRef = $data['TransactionReferenceNumber'] ?? null;
        $this->status         = isset($data['TransactionStatus'])
            ? TransactionStatus::tryFrom($data['TransactionStatus'])
            : null;
    }

    public function getStatus(): ?TransactionStatus
    {
        return $this->status;
    }

    public function getTransactionRef(): ?string
    {
        return $this->transactionRef;
    }

    public function isPaid(): bool
    {
        return $this->status === TransactionStatus::Paid;
    }

    public function isFailed(): bool
    {
        return $this->status === TransactionStatus::Failed;
    }

    public function isSessionEnded(): bool
    {
        return $this->status === TransactionStatus::SessionEnded;
    }

    /**
     * Whether the transaction has a definitive result (paid or failed).
     */
    public function isDecided(): bool
    {
        return $this->isPaid() || $this->isFailed();
    }

    /**
     * Get the full raw data array from Bank Alfalah.
     */
    public function getRawData(): array
    {
        return $this->rawData;
    }
}
