<?php

namespace Mailcandor\Resources;

use Mailcandor\Resource;

/** One email to every subscribed contact of an audience. */
class Broadcasts extends Resource
{
    /** Send now, or at scheduled_at. @param  array{scheduled_at?: string|\DateTimeInterface}  $params */
    public function send(string $id, array $params = []): array
    {
        return $this->client->request('POST', $this->path($id).'/send', self::body($params));
    }
}
