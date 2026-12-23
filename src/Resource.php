<?php

namespace Mailcandor;

/** One area of the API, with the calls they share. Areas with more have a class in Resources/. */
class Resource
{
    public function __construct(protected Client $client, protected string $name) {}

    /** @param  array<string, mixed>  $params */
    public function create(array $params): array
    {
        return $this->client->request('POST', $this->path(), $params);
    }

    /** @param  array<string, mixed>  $params  limit, after, before (emails also take status, suppressions email, audit events action) */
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

    protected function path(?string $id = null): string
    {
        return $id === null ? $this->name : $this->name.'/'.rawurlencode($id);
    }

    /** camelCase aliases (replyTo, scheduledAt) as in the Node SDK; DateTime scheduled_at becomes ISO 8601. */
    protected static function body(array $p): array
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
