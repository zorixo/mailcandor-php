<?php

namespace Mailcandor\Laravel;

use Mailcandor\Client;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/** Symfony Mailer transport: every Laravel Mailable goes out through POST /v1/emails. */
class MailcandorTransport extends AbstractTransport
{
    public function __construct(private Client $client)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $envelope = $message->getEnvelope();
        $addresses = fn (array $list) => array_map(fn (Address $a) => $a->toString(), $list);

        $headers = [];
        foreach ($email->getHeaders()->all() as $header) {
            if (! in_array(strtolower($header->getName()), ['from', 'to', 'cc', 'bcc', 'reply-to', 'subject', 'sender', 'content-type', 'mime-version', 'date', 'message-id', 'return-path'], true)) {
                $headers[$header->getName()] = $header->getBodyAsString();
            }
        }

        $attachments = [];
        foreach ($email->getAttachments() as $part) {
            $attachments[] = array_filter([
                'filename' => $part->getFilename() ?? 'attachment',
                'content' => base64_encode($part->getBody()),
                'content_type' => $part->getContentType(),
                'content_id' => $part->hasContentId() ? $part->getContentId() : null,
            ]);
        }

        $result = $this->client->emails->send(array_filter([
            'from' => $email->getFrom()[0]->toString(),
            'to' => $this->recipients($email, $envelope),
            'cc' => $addresses($email->getCc()),
            'bcc' => $addresses($email->getBcc()),
            'reply_to' => $addresses($email->getReplyTo()),
            'subject' => (string) $email->getSubject(),
            'html' => $email->getHtmlBody() === null ? null : (string) $email->getHtmlBody(),
            'text' => $email->getTextBody() === null ? null : (string) $email->getTextBody(),
            'headers' => $headers,
            'attachments' => $attachments,
        ], fn ($v) => $v !== null && $v !== []));

        $message->setMessageId((string) ($result['id'] ?? ''));
    }

    /** @return list<string> To addresses only: the envelope also lists cc/bcc, which go in their own fields. */
    private function recipients(Email $email, Envelope $envelope): array
    {
        $cc = array_map(fn (Address $a) => strtolower($a->getAddress()), [...$email->getCc(), ...$email->getBcc()]);

        return array_values(array_map(fn (Address $a) => $a->toString(), array_filter($envelope->getRecipients(), fn (Address $a) => ! in_array(strtolower($a->getAddress()), $cc, true))));
    }

    public function __toString(): string
    {
        return 'mailcandor';
    }
}
