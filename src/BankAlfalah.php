<?php

namespace Numanrki\BankAlfalah;

use Numanrki\BankAlfalah\Enums\PaymentType;
use Numanrki\BankAlfalah\Exceptions\HandshakeException;
use Numanrki\BankAlfalah\Exceptions\InvalidConfigException;
use Numanrki\BankAlfalah\Exceptions\PaymentException;
use Numanrki\BankAlfalah\Response\HandshakeResponse;
use Numanrki\BankAlfalah\Response\IpnResponse;

/**
 * Bank Alfalah (Alfa) Payment Gateway SDK.
 *
 * Supports all 7 payment methods: Credit/Debit Card, Alfa Wallet,
 * Bank Account, BNPL, Card on Delivery, JazzCash, and Raast QR.
 *
 * Flow: Handshake → SSO Redirect → Customer Pays → Return → IPN Verify
 *
 * @see https://github.com/numanrki/bank-alfalah-payment-gateway
 */
class BankAlfalah
{
    private const CHANNEL_ID = '1001';
    private const CIPHER     = 'aes-128-cbc';

    private Config $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * Create a new instance from an array of config values.
     *
     * @param array{
     *     merchant_id: string,
     *     store_id: string,
     *     merchant_hash: string,
     *     merchant_username: string,
     *     merchant_password: string,
     *     key1: string,
     *     key2: string,
     *     sandbox?: bool
     * } $config
     */
    public static function make(array $config): self
    {
        return new self(Config::fromArray($config));
    }

    /**
     * Get the current configuration.
     */
    public function getConfig(): Config
    {
        return $this->config;
    }

    /* =========================================================
     * Step 1: Handshake — Get AuthToken from Bank Alfalah
     * ========================================================= */

    /**
     * Perform a handshake with Bank Alfalah to get an AuthToken.
     *
     * @throws InvalidConfigException If config is incomplete.
     * @throws HandshakeException     If the handshake fails.
     */
    public function handshake(Transaction $transaction): HandshakeResponse
    {
        $this->config->validate();

        $post = [
            'HS_IsRedirectionRequest'       => 0,
            'HS_ChannelId'                  => self::CHANNEL_ID,
            'HS_MerchantId'                 => $this->config->getMerchantId(),
            'HS_StoreId'                    => $this->config->getStoreId(),
            'HS_ReturnURL'                  => $transaction->getReturnUrl(),
            'HS_MerchantHash'               => $this->config->getMerchantHash(),
            'HS_MerchantUsername'            => $this->config->getMerchantUsername(),
            'HS_MerchantPassword'            => $this->config->getMerchantPassword(),
            'HS_TransactionReferenceNumber'  => $transaction->getReferenceNumber(),
        ];

        $requestHash = $this->encrypt($post);
        $post['HS_RequestHash'] = $requestHash;

        $body = $this->httpPost($this->config->getHandshakeUrl(), $post);

        if (empty($body)) {
            throw new HandshakeException(
                'Empty response from Bank Alfalah. The gateway may be down.'
            );
        }

        $json = json_decode($body);

        if (!$json) {
            throw new HandshakeException(
                'Invalid JSON from Bank Alfalah: ' . substr($body, 0, 200)
            );
        }

        if (empty($json->AuthToken)) {
            $msg = $json->message ?? $json->Message ?? $json->ErrorMessage ?? json_encode($json);
            throw new HandshakeException(
                'Bank Alfalah rejected handshake: ' . $msg
            );
        }

        return new HandshakeResponse(
            success: ($json->success ?? 'false') === 'true' || ($json->success ?? false) === true,
            authToken: $json->AuthToken,
            returnUrl: $json->ReturnURL ?? $transaction->getReturnUrl(),
            requestHash: $requestHash,
        );
    }

    /* =========================================================
     * Step 2: Build SSO Form — HTML form to redirect customer
     * ========================================================= */

    /**
     * Build a hidden HTML form that auto-submits to Bank Alfalah SSO.
     *
     * Echo or return this in your controller/view to redirect the customer
     * to the Bank Alfalah payment portal.
     *
     * @param HandshakeResponse $handshake Result from handshake().
     * @param Transaction       $transaction  The transaction details.
     * @return string HTML form with auto-submit script.
     */
    public function buildRedirectForm(
        HandshakeResponse $handshake,
        Transaction $transaction
    ): string {
        $post = [
            'AuthToken'                  => $handshake->getAuthToken(),
            'RequestHash'                => $handshake->getRequestHash(),
            'ChannelId'                  => self::CHANNEL_ID,
            'Currency'                   => $transaction->getCurrency(),
            'ReturnURL'                  => $handshake->getReturnUrl(),
            'MerchantId'                 => $this->config->getMerchantId(),
            'StoreId'                    => $this->config->getStoreId(),
            'MerchantHash'               => $this->config->getMerchantHash(),
            'MerchantUsername'           => $this->config->getMerchantUsername(),
            'MerchantPassword'           => $this->config->getMerchantPassword(),
            'TransactionTypeId'          => $transaction->getPaymentType()->value,
            'TransactionReferenceNumber' => $transaction->getReferenceNumber(),
            'TransactionAmount'          => $transaction->getAmount(),
        ];

        if ($transaction->getEmail()) {
            $post['EmailAddress'] = $transaction->getEmail();
        }
        if ($transaction->getPhone()) {
            $post['MobileNumber'] = $transaction->getPhone();
        }

        $post['RequestHash'] = $this->encrypt($post);

        $fields = '';
        foreach ($post as $key => $value) {
            $fields .= sprintf(
                '<input type="hidden" name="%s" value="%s" />',
                htmlspecialchars($key, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8')
            );
        }

        $ssoUrl = htmlspecialchars($this->config->getSsoUrl(), ENT_QUOTES, 'UTF-8');

        return <<<HTML
<form id="BankAlfalahRedirectForm" method="post" action="{$ssoUrl}">
    {$fields}
</form>
<script>document.getElementById('BankAlfalahRedirectForm').submit();</script>
HTML;
    }

    /**
     * Build a full HTML redirect page with a loading spinner.
     *
     * @param HandshakeResponse $handshake   Result from handshake().
     * @param Transaction       $transaction The transaction details.
     * @param string            $message     Loading message to display.
     * @return string Full HTML page.
     */
    public function buildRedirectPage(
        HandshakeResponse $handshake,
        Transaction $transaction,
        string $message = 'Redirecting to payment gateway...'
    ): string {
        $form = $this->buildRedirectForm($handshake, $transaction);
        $msg  = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Redirecting to Payment...</title>
    <style>
        body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;display:flex;justify-content:center;align-items:center;min-height:100vh;margin:0;background:#f5f5f5}
        .box{text-align:center;background:#fff;padding:40px 60px;border-radius:12px;box-shadow:0 2px 20px rgba(0,0,0,.1)}
        .spinner{border:4px solid #f3f3f3;border-top:4px solid #c41e3a;border-radius:50%;width:40px;height:40px;animation:spin 1s linear infinite;margin:0 auto 20px}
        @keyframes spin{0%{transform:rotate(0)}100%{transform:rotate(360deg)}}
        p{color:#555;font-size:16px;margin:0}
    </style>
</head>
<body>
    <div class="box">
        <div class="spinner"></div>
        <p>{$msg}</p>
    </div>
    {$form}
</body>
</html>
HTML;
    }

    /* =========================================================
     * Step 3: Verify Payment — Check IPN status
     * ========================================================= */

    /**
     * Check payment status via Bank Alfalah IPN endpoint.
     *
     * Call this after the customer returns from the payment portal,
     * or from a scheduled job/cron to check pending payments.
     *
     * @throws PaymentException On connection failure.
     */
    public function checkStatus(string $transactionRef): IpnResponse
    {
        $url  = $this->config->getIpnUrl($transactionRef);
        $body = $this->httpGet($url);

        if (empty($body)) {
            throw new PaymentException(
                'Empty response from Bank Alfalah IPN for transaction: ' . $transactionRef
            );
        }

        // Bank Alfalah returns JSON-encoded string inside JSON — double decode
        $first = json_decode($body, true);

        if (is_string($first)) {
            $second = json_decode($first, true);
            $data = is_array($second) ? $second : [];
        } elseif (is_array($first)) {
            $data = $first;
        } else {
            $data = [];
        }

        return new IpnResponse($data);
    }

    /**
     * Check status with retry (useful on return URL where Bank Alfalah may need time).
     *
     * @param string $transactionRef Transaction reference number.
     * @param int    $maxRetries     Number of retries (default: 3).
     * @param int    $delaySeconds   Seconds between retries (default: 3).
     * @throws PaymentException
     */
    public function checkStatusWithRetry(
        string $transactionRef,
        int $maxRetries = 3,
        int $delaySeconds = 3
    ): IpnResponse {
        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            $response = $this->checkStatus($transactionRef);

            if ($response->isDecided()) {
                return $response;
            }

            if ($attempt < $maxRetries) {
                sleep($delaySeconds);
            }
        }

        return $response;
    }

    /* =========================================================
     * Encryption
     * ========================================================= */

    /**
     * Encrypt an array of key-value pairs using AES-128-CBC.
     *
     * @param array<string, mixed> $data
     * @return string Base64-encoded encrypted hash.
     */
    public function encrypt(array $data): string
    {
        $parts = [];
        foreach ($data as $key => $value) {
            $parts[] = $key . '=' . $value;
        }
        $plaintext = implode('&', $parts);

        $key = mb_convert_encoding($this->config->getKeyOne(), 'UTF-8');
        $iv  = mb_convert_encoding($this->config->getKeyTwo(), 'UTF-8');

        $encrypted = openssl_encrypt(
            mb_convert_encoding($plaintext, 'UTF-8'),
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );

        return base64_encode($encrypted);
    }

    /* =========================================================
     * HTTP Client (pure curl — zero dependencies)
     * ========================================================= */

    /**
     * @throws PaymentException
     */
    private function httpPost(string $url, array $data): string
    {
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 45,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            throw new PaymentException(
                'Could not connect to Bank Alfalah: ' . $error
            );
        }

        return (string) $response;
    }

    /**
     * @throws PaymentException
     */
    private function httpGet(string $url): string
    {
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new PaymentException(
                'Could not connect to Bank Alfalah IPN: ' . $error
            );
        }

        return (string) $response;
    }
}
