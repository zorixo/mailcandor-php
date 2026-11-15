<?php

namespace Mailcandor;

/**
 * One area of the API. Methods mirror the Node SDK:
 *   emails: send, get, list, update, cancel, check     batch: send
 *   domains: create, list, get, verify, health         apiKeys: create, list
 *   receiving: list, get, attachments, attachment      suppressions: list, create, remove
 *   webhooks: create, list, get, update, remove, rotateSecret, messages, attempts, replay
 *   reviews: list, get, reply
 */
class Resource
{
    public function __construct(private Client $client, private string $name) {}

    /** @param  array<string, mixed>  $params */
    public function send(array $params, ?string $idempotencyKey = null): array
    {
        return match ($this->name) {
            'emails' => $this->client->request('POST', 'emails', self::body($params), idempotencyKey: $idempotencyKey),
            'batch' => $this->client->request('POST', 'emails/batch', array_map(self::body(...), $params), idempotencyKey: $idempotencyKey),
            default => throw new \BadMethodCallException("{$this->name} has no send()"),
        };
    }

    /** @param  array<string, mixed>  $params */
    public function create(array $params): array
    {
        return $this->client->request('POST', $this->path(), $params);
    }

    /** @param  array<string, mixed>  $params  limit, after, before (and status for emails) */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', $this->path(), query: $params);
    }

    public function get(string $id): array
    {
        return $this->client->request('GET', $this->path($id));
    }

    /** @param  array<string, mixed>  $params */
    public function update(string $id, array $params): array
    {
        return $this->client->request('PATCH', $this->path($id), $params);
    }

    public function remove(string $id): array
    {
        return $this->client->request('DELETE', $this->path($id));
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

    public function verify(string $id): array
    {
        return $this->client->request('POST', $this->path($id).'/verify');
    }

    public function health(string $id): array
    {
        return $this->client->request('GET', $this->path($id).'/health');
    }

    public function attachments(string $emailId): array
    {
        return $this->client->request('GET', $this->path($emailId).'/attachments');
    }

    public function attachment(string $emailId, string $attachmentId): array
    {
        return $this->client->request('GET', $this->path($emailId).'/attachments/'.rawurlencode($attachmentId));
    }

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

    /** @param  array<string, mixed>  $params */
    public function reply(string $id, array $params): array
    {
        return $this->client->request('POST', $this->path($id).'/reply', $params);
    }

    private function path(?string $id = null): string
    {
        $base = $this->name === 'receiving' ? 'emails/receiving' : $this->name;

        return $id === null ? $base : $base.'/'.rawurlencode($id);
    }

    /** camelCase aliases (replyTo, scheduledAt) as in the Node SDK; DateTime scheduled_at becomes ISO 8601. */
    private static function body(array $p): array
    {
        foreach (['replyTo' => 'reply_to', 'scheduledAt' => 'scheduled_at'] as $from => $to) {
            if (array_key_exists($from, $p)) {
                $p[$to] ??= $p[$from];
                unset($p[$from]);
            }
        }
        if (($p['scheduled_at'] ?? null) instanceof \DateTimeInterface) {
            $p['scheduled_at'] = $p['scheduled_at']->format(DATE_ATOM);
        }

        return $p;
    }
}
