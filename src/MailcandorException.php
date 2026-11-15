<?php

namespace Mailcandor;

/** An API or network error. type and field come straight from the API's error body. */
class MailcandorException extends \RuntimeException
{
    public function __construct(string $message, public readonly string $type = 'error', public readonly ?string $field = null, public readonly int $status = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $status, $previous);
    }
}
