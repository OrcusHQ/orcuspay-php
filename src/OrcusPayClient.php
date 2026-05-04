<?php

namespace OrcusPay;

final class OrcusPayClient
{
    public const DEFAULT_API_URL = 'https://brain.orcuspay.com/api';

    private string $accessKey;
    private string $secretKey;
    private string $apiUrl;
    private int $timeout;

    public function __construct(string $accessKey, string $secretKey, array $options = [])
    {
        $this->accessKey = $accessKey;
        $this->secretKey = $secretKey;
        $this->apiUrl = rtrim($options['api_url'] ?? self::DEFAULT_API_URL, '/');
        $this->timeout = (int) ($options['timeout'] ?? 30);
    }

    public function createCheckoutSession(array $payload): array
    {
        return $this->request('POST', '/checkout/session', $payload);
    }

    public function retrieveCheckoutSession(string $sessionId): array
    {
        return $this->request('POST', '/checkout/session/' . rawurlencode($sessionId));
    }

    public function listPayments(array $query = []): array
    {
        return $this->request('GET', '/v1/payments', [], $query);
    }

    public function getPayment(string $id): array
    {
        return $this->request('GET', '/v1/payments/' . rawurlencode($id));
    }

    public function listPaymentLinks(array $query = []): array
    {
        return $this->request('GET', '/v1/payment-links', [], $query);
    }

    public function createPaymentLink(array $payload): array
    {
        return $this->request('POST', '/v1/payment-links', $payload);
    }

    public function getPaymentLink(string $id): array
    {
        return $this->request('GET', '/v1/payment-links/' . rawurlencode($id));
    }

    private function request(string $method, string $path, array $payload = [], array $query = []): array
    {
        $url = $this->apiUrl . $path;
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        $curl = curl_init($url);
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'x-auth-access-key: ' . $this->accessKey,
            'x-auth-secret-key: ' . $this->secretKey,
        ];

        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        if ($method !== 'GET') {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
        }

        $response = curl_exec($curl);
        if ($response === false) {
            $error = curl_error($curl);
            curl_close($curl);
            throw new OrcusPayException('Orcuspay request failed: ' . $error);
        }

        $info = curl_getinfo($curl);
        curl_close($curl);

        $body = substr($response, $info['header_size']);
        $decoded = $body === '' ? [] : json_decode($body, true);
        if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            throw new OrcusPayException('Invalid Orcuspay JSON response: ' . json_last_error_msg());
        }

        $status = (int) $info['http_code'];
        if ($status < 200 || $status >= 300) {
            $message = $decoded['message'] ?? $decoded['error'] ?? 'HTTP ' . $status;
            throw new OrcusPayException($message, $status, $decoded);
        }

        return $decoded;
    }
}
