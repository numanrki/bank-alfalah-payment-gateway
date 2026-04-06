<?php

namespace Numanrki\BankAlfalah\Response;

/**
 * Typed response from the Bank Alfalah handshake endpoint.
 */
class HandshakeResponse
{
    private bool $success;
    private string $authToken;
    private string $returnUrl;
    private string $requestHash;

    public function __construct(
        bool $success,
        string $authToken,
        string $returnUrl,
        string $requestHash
    ) {
        $this->success     = $success;
        $this->authToken   = $authToken;
        $this->returnUrl   = $returnUrl;
        $this->requestHash = $requestHash;
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function getAuthToken(): string
    {
        return $this->authToken;
    }

    public function getReturnUrl(): string
    {
        return $this->returnUrl;
    }

    public function getRequestHash(): string
    {
        return $this->requestHash;
    }
}
