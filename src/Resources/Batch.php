<?php

namespace Mailcandor\Resources;

use Mailcandor\Resource;

/** Up to 100 emails in one call, all or none. No attachments or scheduling. */
class Batch extends Resource
{
    /** @param  list<array<string, mixed>>  $emails */
    public function send(array $emails, ?string $idempotencyKey = null): array
    {
        return $this->client->request('POST', 'emails/batch', array_map(self::body(...), $emails), idempotencyKey: $idempotencyKey);
    }
}
