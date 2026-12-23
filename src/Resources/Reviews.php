<?php

namespace Mailcandor\Resources;

use Mailcandor\Resource;

/** Reviews of your sending by our team. */
class Reviews extends Resource
{
    /** @param  array<string, mixed>  $params */
    public function reply(string $id, array $params): array
    {
        return $this->client->request('POST', $this->path($id).'/reply', $params);
    }
}
