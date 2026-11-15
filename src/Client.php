<?php

namespace Mailcandor;

use GuzzleHttp\Client as Http;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;

/**
 * $mailcandor = new Mailcandor\Client('mc_live_...');
 * $mailcandor->emails->send(['from' => ..., 'to' => ..., 'subject' => ..., 'html' => ...]);
 */
class Client
{
    public readonly Resource $emails;
    public readonly Resource $batch;
    public readonly Resource $domains;
    public readonly Resource $apiKeys;
    public readonly Resource $webhooks;
    public readonly Resource $receiving;
    public readonly Resource $suppressions;
    public readonly Resource $reviews;

    private ClientInterface $http;

    public function __construct(?string $apiKey = null, string $baseUrl = 'https://api.mailcandor.com/v1', ?ClientInterface $http = null, float $timeout = 30)
    {
        $apiKey ??= getenv('MAILCANDOR_API_KEY') ?: null;
        if (! $apiKey) {
            throw new \InvalidArgumentException('Missing API key. Pass it to new Mailcandor\\Client("mc_live_...") or set MAILCANDOR_API_KEY.');
        }
        $this->http = $http ?? new Http([
            'base_uri' => rtrim($baseUrl, '/').'/',
            'timeout' => $timeout,
            'headers' => ['Authorization' => "Bearer {$apiKey}", 'Accept' => 'application/json', 'User-Agent' => 'mailcandor-php/0.1.0'],
        ]);
        $this->emails = new Resource($this, 'emails');
        $this->batch = new Resource($this, 'batch');
        $this->domains = new Resource($this, 'domains');
        $this->apiKeys = new Resource($this, 'api-keys');
        $this->webhooks = new Resource($this, 'webhooks');
        $this->receiving = new Resource($this, 'receiving');
        $this->suppressions = new Resource($this, 'suppressions');
        $this->reviews = new Resource($this, 'reviews');
    }

    /** @return array<string, mixed> */
    public function whoami(): array
    {
        return $this->request('GET', 'whoami');
    }

    /** @return array<string, mixed> */
    public function usage(): array
    {
        return $this->request('GET', 'usage');
    }

    /**
     * @param  array<string, mixed>|list<mixed>|null  $body
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function request(string $method, string $path, ?array $body = null, array $query = [], ?string $idempotencyKey = null): array
    {
        $options = ['query' => array_filter($query, fn ($v) => $v !== null)];
        if ($body !== null) {
            $options['json'] = $body;
        }
        if ($idempotencyKey !== null) {
            $options['headers'] = ['Idempotency-Key' => $idempotencyKey];
        }
        try {
            $response = $this->http->request($method, ltrim($path, '/'), $options);
        } catch (RequestException $e) {
            $res = $e->getResponse();
            if ($res === null) {
                throw new MailcandorException($e->getMessage(), 'network_error', null, 0, $e);
            }
            $error = (array) (json_decode((string) $res->getBody(), true)['error'] ?? []);
            throw new MailcandorException((string) ($error['message'] ?? "HTTP {$res->getStatusCode()}"), (string) ($error['type'] ?? 'http_error'), $error['field'] ?? null, $res->getStatusCode(), $e);
        } catch (GuzzleException $e) {
            throw new MailcandorException($e->getMessage(), 'network_error', null, 0, $e);
        }
        $text = (string) $response->getBody();

        return $text === '' ? [] : (array) json_decode($text, true, flags: JSON_THROW_ON_ERROR);
    }
}
