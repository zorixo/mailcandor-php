<?php

namespace Mailcandor\Resources;

use Mailcandor\Resource;

/** Webhooks and their deliveries. To check a signature, see Mailcandor\Webhook::verify(). */
class Webhooks extends Resource
{
    public function rotateSecret(string $id): array
    {
        return $this->client->request('POST', $this->path($id).'/rotate-secret');
    }

    public function messages(string $id, array $params = []): array
    {
        return $this->client->request('GET', $this->path($id).'/messages', query: $params);
    }

    public function attempts(string $id, string $messageId): array
    {
        return $this->client->request('GET', $this->path($id).'/messages/'.rawurlencode($messageId).'/attempts');
    }

    public function replay(string $id, string $messageId): array
    {
        return $this->client->request('POST', $this->path($id).'/messages/'.rawurlencode($messageId).'/replay');
    }
}
