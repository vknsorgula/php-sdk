<?php

declare(strict_types=1);

namespace VknSorgula;

use VknSorgula\Exception\ApiException;
use VknSorgula\Exception\AuthenticationException;
use VknSorgula\Exception\NotFoundException;
use VknSorgula\Exception\RateLimitException;
use VknSorgula\Exception\ValidationException;

/**
 * VKN Sorgula API istemcisi.
 *
 * Ornek:
 *   $client = new \VknSorgula\Client('YOUR_API_KEY');
 *   $company = $client->company('0123456789');
 *   echo $company['unvan'];
 */
class Client
{
    public const VERSION = '1.0.0';

    private string $apiKey;
    private string $baseUrl;
    private int $timeout;

    /**
     * @param string $apiKey  API anahtariniz (Bearer token).
     * @param array{base_url?:string,timeout?:int} $options
     */
    public function __construct(string $apiKey, array $options = [])
    {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('API anahtari bos olamaz.');
        }

        $this->apiKey  = $apiKey;
        $this->baseUrl = rtrim($options['base_url'] ?? 'https://vknsorgula.net', '/');
        $this->timeout = $options['timeout'] ?? 15;
    }

    /**
     * VKN ile firma sorgular.
     *
     * @param string $vkn 10-11 haneli Vergi Kimlik Numarasi.
     * @return array<string,mixed> Firma verisi (data alani).
     */
    public function company(string $vkn): array
    {
        if (!preg_match('/^\d{10,11}$/', $vkn)) {
            throw new ValidationException('Gecersiz VKN formati (10-11 rakam olmali).');
        }

        $response = $this->request('/api/v1/company', ['vkn' => $vkn]);

        return $response['data'] ?? [];
    }

    /**
     * Kota bilgisini doner.
     *
     * @return array<string,mixed>
     */
    public function quota(): array
    {
        $response = $this->request('/api/v1/quota');

        return $response['quota'] ?? [];
    }

    /**
     * @param array<string,string> $query
     * @return array<string,mixed>
     */
    private function request(string $path, array $query = []): array
    {
        $url = $this->baseUrl . $path;
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->apiKey,
                'Accept: application/json',
                'User-Agent: vknsorgula-php-sdk/' . self::VERSION,
            ],
        ]);

        $body   = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error  = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new ApiException('HTTP istegi basarisiz: ' . $error);
        }

        $data = json_decode((string) $body, true);
        if (!is_array($data)) {
            throw new ApiException('Gecersiz JSON yaniti.', $status);
        }

        $this->throwForStatus($status, $data);

        return $data;
    }

    /**
     * @param array<string,mixed> $data
     */
    private function throwForStatus(int $status, array $data): void
    {
        if ($status >= 200 && $status < 300) {
            return;
        }

        $message = $data['error'] ?? 'Bilinmeyen API hatasi.';

        switch ($status) {
            case 400:
                throw new ValidationException($message, $status);
            case 401:
                throw new AuthenticationException($message, $status);
            case 404:
                throw new NotFoundException($message, $status);
            case 429:
                throw new RateLimitException($message, $status);
            default:
                throw new ApiException($message, $status);
        }
    }
}
