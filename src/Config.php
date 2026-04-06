<?php

namespace Numanrki\BankAlfalah;

use Numanrki\BankAlfalah\Exceptions\InvalidConfigException;

/**
 * Holds all merchant configuration for Bank Alfalah payment gateway.
 *
 * Get these values from the Bank Alfalah Merchant Portal.
 */
class Config
{
    private string $merchantId;
    private string $storeId;
    private string $merchantHash;
    private string $merchantUsername;
    private string $merchantPassword;
    private string $keyOne;
    private string $keyTwo;
    private bool $sandbox;

    public function __construct(array $config)
    {
        $this->merchantId       = $config['merchant_id'] ?? '';
        $this->storeId          = $config['store_id'] ?? '';
        $this->merchantHash     = $config['merchant_hash'] ?? '';
        $this->merchantUsername = $config['merchant_username'] ?? '';
        $this->merchantPassword = $config['merchant_password'] ?? '';
        $this->keyOne           = $config['key1'] ?? '';
        $this->keyTwo           = $config['key2'] ?? '';
        $this->sandbox          = (bool) ($config['sandbox'] ?? false);
    }

    /**
     * Validate that all required fields are present.
     *
     * @throws InvalidConfigException
     */
    public function validate(): void
    {
        $required = [
            'merchant_id'       => $this->merchantId,
            'store_id'          => $this->storeId,
            'merchant_hash'     => $this->merchantHash,
            'merchant_username' => $this->merchantUsername,
            'merchant_password' => $this->merchantPassword,
            'key1'              => $this->keyOne,
            'key2'              => $this->keyTwo,
        ];

        $missing = [];
        foreach ($required as $key => $value) {
            if (empty($value)) {
                $missing[] = $key;
            }
        }

        if (!empty($missing)) {
            throw new InvalidConfigException(
                'Missing required Bank Alfalah configuration: ' . implode(', ', $missing)
            );
        }
    }

    public function getMerchantId(): string
    {
        return $this->merchantId;
    }

    public function getStoreId(): string
    {
        return $this->storeId;
    }

    public function getMerchantHash(): string
    {
        return $this->merchantHash;
    }

    public function getMerchantUsername(): string
    {
        return $this->merchantUsername;
    }

    public function getMerchantPassword(): string
    {
        return $this->merchantPassword;
    }

    public function getKeyOne(): string
    {
        return $this->keyOne;
    }

    public function getKeyTwo(): string
    {
        return $this->keyTwo;
    }

    public function isSandbox(): bool
    {
        return $this->sandbox;
    }

    /**
     * Base URL for all API endpoints.
     */
    public function getBaseUrl(): string
    {
        return $this->sandbox
            ? 'https://sandbox.bankalfalah.com'
            : 'https://payments.bankalfalah.com';
    }

    /**
     * Handshake endpoint URL.
     */
    public function getHandshakeUrl(): string
    {
        return $this->getBaseUrl() . '/HS/HS/HS';
    }

    /**
     * SSO redirect endpoint URL.
     */
    public function getSsoUrl(): string
    {
        return $this->getBaseUrl() . '/SSO/SSO/SSO';
    }

    /**
     * IPN (Instant Payment Notification) endpoint URL for a given transaction.
     */
    public function getIpnUrl(string $transactionRef): string
    {
        return $this->getBaseUrl()
            . '/HS/api/IPN/OrderStatus/'
            . $this->merchantId . '/'
            . $this->storeId . '/'
            . $transactionRef;
    }

    /**
     * Create Config from an associative array.
     */
    public static function fromArray(array $config): self
    {
        return new self($config);
    }
}
