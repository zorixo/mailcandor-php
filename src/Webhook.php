<?php

namespace Mailcandor;

/** Verify a Mailcandor webhook delivery (Standard Webhooks signing, also sent as svix-*). */
final class Webhook
{
    /**
     * @param  string  $payload  the raw request body
     * @param  array<string, string|list<string>>  $headers
     * @return array<string, mixed> the event
     *
     * @throws MailcandorException when the signature or timestamp is wrong
     */
    public static function verify(string $payload, array $headers, string $secret, int $tolerance = 300): array
    {
        $h = array_change_key_case($headers);
        $get = fn (string ...$names) => array_reduce($names, fn ($found, $n) => $found ?? (is_array($h[$n] ?? null) ? $h[$n][0] : ($h[$n] ?? null)), null);
        $id = $get('webhook-id', 'svix-id');
        $ts = $get('webhook-timestamp', 'svix-timestamp');
        $sigs = $get('webhook-signature', 'svix-signature');
        if (! $id || ! $ts || ! $sigs) {
            throw new MailcandorException('Missing webhook signature headers', 'invalid_signature');
        }
        if (abs(time() - (int) $ts) > $tolerance) {
            throw new MailcandorException('Webhook timestamp is too old or too far ahead', 'invalid_signature');
        }
        $key = base64_decode((string) preg_replace('/^(mcws_|whsec_)/', '', $secret), true);
        $expected = base64_encode(hash_hmac('sha256', "{$id}.{$ts}.{$payload}", (string) $key, true));
        foreach (explode(' ', $sigs) as $candidate) {
            [$version, $value] = array_pad(explode(',', $candidate, 2), 2, '');
            if ($version === 'v1' && hash_equals($expected, $value)) {
                return (array) json_decode($payload, true);
            }
        }
        throw new MailcandorException('Webhook signature does not match', 'invalid_signature');
    }
}
