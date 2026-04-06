<?php

namespace Numanrki\BankAlfalah;

use Numanrki\BankAlfalah\Enums\PaymentType;

/**
 * Represents a single payment transaction to be sent to Bank Alfalah.
 */
class Transaction
{
    private string $referenceNumber;
    private float $amount;
    private string $currency;
    private PaymentType $paymentType;
    private string $returnUrl;
    private string $email = '';
    private string $phone = '';

    public function __construct(
        string $referenceNumber,
        float $amount,
        string $currency = 'PKR',
        PaymentType $paymentType = PaymentType::CreditDebitCard,
        string $returnUrl = ''
    ) {
        $this->referenceNumber = $referenceNumber;
        $this->amount          = $amount;
        $this->currency        = strtoupper($currency);
        $this->paymentType     = $paymentType;
        $this->returnUrl       = $returnUrl;
    }

    /**
     * Fluent builder: Create a new transaction.
     */
    public static function create(string $referenceNumber, float $amount): self
    {
        return new self($referenceNumber, $amount);
    }

    public function currency(string $currency): self
    {
        $this->currency = strtoupper($currency);
        return $this;
    }

    public function paymentType(PaymentType $type): self
    {
        $this->paymentType = $type;
        return $this;
    }

    public function returnUrl(string $url): self
    {
        $this->returnUrl = $url;
        return $this;
    }

    public function email(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function phone(string $phone): self
    {
        $this->phone = $phone;
        return $this;
    }

    public function getReferenceNumber(): string
    {
        return $this->referenceNumber;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getPaymentType(): PaymentType
    {
        return $this->paymentType;
    }

    public function getReturnUrl(): string
    {
        return $this->returnUrl;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    /**
     * Generate a unique transaction reference number.
     */
    public static function generateRef(): string
    {
        return time() . random_int(1000, 9999);
    }
}
