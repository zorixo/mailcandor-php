<?php

namespace Mailcandor\Resources;

use Mailcandor\Resource;

/** Received emails and their attachments. */
class Receiving extends Resource
{
    public function attachments(string $emailId): array
    {
        return $this->client->request('GET', $this->path($emailId).'/attachments');
    }

    public function attachment(string $emailId, string $attachmentId): array
    {
        return $this->client->request('GET', $this->path($emailId).'/attachments/'.rawurlencode($attachmentId));
    }
}
