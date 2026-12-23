<?php

namespace Mailcandor\Resources;

use Mailcandor\Resource;

/** Sending domains and their DNS records. */
class Domains extends Resource
{
    public function verify(string $id): array
    {
        return $this->client->request('POST', $this->path($id).'/verify');
    }

    public function health(string $id): array
    {
        return $this->client->request('GET', $this->path($id).'/health');
    }
}
