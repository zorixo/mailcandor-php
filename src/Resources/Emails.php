<?php

namespace Mailcandor\Resources;

use Mailcandor\Resource;

/** Send, look up, reschedule, cancel and check emails. */
class Emails extends Resource
{
    /** @param  array<string, mixed>  $params */
    public function send(array $params, ?string $idempotencyKey = null): array
    {
        return $this->client->request('POST', 'emails', self::body($params), idempotencyKey: $idempotencyKey);
    }

    public function cancel(string $id): array
    {
        return $this->client->request('POST', $this->path($id).'/cancel');
    }

    /** @param  array<string, mixed>  $params */
    public function check(array $params): array
    {
        return $this->client->request('POST', 'emails/check', self::body($params));
    }
}
