<?php

namespace Mailcandor\Resources;

use Mailcandor\Client;

/** People in an audience. $contact is a contact's id or email address. */
class Contacts
{
    public function __construct(private Client $client) {}

    /** @param  array<string, mixed>  $params */
    public function create(string $audienceId, array $params): array
    {
        return $this->client->request('POST', $this->path($audienceId), $params);
    }

    /** @param  array<string, mixed>  $params  limit, after, before */
    public function list(string $audienceId, array $params = []): array
    {
        return $this->client->request('GET', $this->path($audienceId), query: $params);
    }

    public function get(string $audienceId, string $contact): array
    {
        return $this->client->request('GET', $this->path($audienceId, $contact));
    }

    /** @param  array<string, mixed>  $params */
    public function update(string $audienceId, string $contact, array $params): array
    {
        return $this->client->request('PATCH', $this->path($audienceId, $contact), $params);
    }

    public function remove(string $audienceId, string $contact): array
    {
        return $this->client->request('DELETE', $this->path($audienceId, $contact));
    }

    private function path(string $audienceId, ?string $contact = null): string
    {
        return 'audiences/'.rawurlencode($audienceId).'/contacts'.($contact === null ? '' : '/'.rawurlencode($contact));
    }
}
