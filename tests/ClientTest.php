<?php

namespace Mailcandor\Tests;

use GuzzleHttp\Client as Http;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Mailcandor\Client;
use Mailcandor\Laravel\MailcandorTransport;
use Mailcandor\MailcandorException;
use Mailcandor\Webhook;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mime\Email;

class ClientTest extends TestCase
{
    /** @var list<array{request: \Psr\Http\Message\RequestInterface}> */
    private array $history = [];

    private function client(Response ...$responses): Client
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new Client('mc_live_test', http: new Http(['handler' => $stack, 'base_uri' => 'https://api.mailcandor.com/v1/', 'headers' => ['Authorization' => 'Bearer mc_live_test']]));
    }

    private function sent(int $i = 0): array
    {
        return json_decode((string) $this->history[$i]['request']->getBody(), true);
    }

    public function test_send_posts_the_api_body_with_aliases_and_idempotency(): void
    {
        $mc = $this->client(new Response(202, [], '{"id":"e1","status":"scheduled"}'));

        $out = $mc->emails->send(['from' => 'a@x.test', 'to' => 'b@y.test', 'subject' => 'Hi', 'text' => 'Hi', 'replyTo' => 'r@y.test', 'scheduledAt' => new \DateTimeImmutable('2030-01-01T09:00:00Z')], 'key-1');

        $this->assertSame('e1', $out['id']);
        $req = $this->history[0]['request'];
        $this->assertSame('https://api.mailcandor.com/v1/emails', (string) $req->getUri());
        $this->assertSame('key-1', $req->getHeaderLine('Idempotency-Key'));
        $this->assertSame('r@y.test', $this->sent()['reply_to']);
        $this->assertSame('2030-01-01T09:00:00+00:00', $this->sent()['scheduled_at']);
        $this->assertArrayNotHasKey('replyTo', $this->sent());
    }

    public function test_api_errors_throw_with_type_field_and_status(): void
    {
        $mc = $this->client(new Response(403, [], '{"error":{"type":"domain_not_verified","message":"Verify it first","field":"from"}}'));

        try {
            $mc->emails->send(['from' => 'a@x.test', 'to' => 'b@y.test', 'subject' => 's', 'text' => 't']);
            $this->fail('expected an exception');
        } catch (MailcandorException $e) {
            $this->assertSame('domain_not_verified', $e->type);
            $this->assertSame('from', $e->field);
            $this->assertSame(403, $e->status);
        }
    }

    public function test_paths_for_receiving_webhooks_and_cancel(): void
    {
        $mc = $this->client(new Response(200, [], '{}'), new Response(200, [], '{}'), new Response(200, [], '{}'));
        $mc->receiving->attachment('e1', 'a 1');
        $mc->webhooks->replay('w1', 'm1');
        $mc->emails->cancel('e9');

        $this->assertSame('/v1/emails/receiving/e1/attachments/a%201', $this->history[0]['request']->getUri()->getPath());
        $this->assertSame('POST', $this->history[1]['request']->getMethod());
        $this->assertSame('/v1/emails/e9/cancel', $this->history[2]['request']->getUri()->getPath());
    }

    public function test_contacts_and_broadcasts(): void
    {
        $mc = $this->client(new Response(200, [], '{}'), new Response(202, [], '{}'));
        $mc->contacts->update('a1', 'jo+x@b.test', ['first_name' => 'Jo']);
        $mc->broadcasts->send('b1');

        $this->assertSame('PATCH', $this->history[0]['request']->getMethod());
        $this->assertSame('/v1/audiences/a1/contacts/jo%2Bx%40b.test', $this->history[0]['request']->getUri()->getPath());
        $this->assertSame('{}', (string) $this->history[1]['request']->getBody());
    }

    public function test_webhook_verify_accepts_valid_and_rejects_tampered(): void
    {
        $secret = 'mcws_'.base64_encode(str_repeat('k', 32));
        $payload = '{"type":"email.bounced","data":{"email_id":"e1"}}';
        $ts = (string) time();
        $sig = base64_encode(hash_hmac('sha256', "m1.{$ts}.{$payload}", str_repeat('k', 32), true));

        $this->assertSame('email.bounced', Webhook::verify($payload, ['Webhook-Id' => 'm1', 'Webhook-Timestamp' => $ts, 'Webhook-Signature' => "v1,{$sig}"], $secret)['type']);
        $this->expectException(MailcandorException::class);
        Webhook::verify($payload.' ', ['svix-id' => 'm1', 'svix-timestamp' => $ts, 'svix-signature' => "v1,{$sig}"], $secret);
    }

    public function test_laravel_transport_maps_a_symfony_email(): void
    {
        $mc = $this->client(new Response(202, [], '{"id":"e7","status":"queued"}'));
        $email = (new Email)->from('Acme <hello@acme.test>')->to('sam@example.test')->cc('boss@example.test')->bcc('log@acme.test')
            ->replyTo('help@acme.test')->subject('Order 42')->html('<p>Thanks</p>')->text('Thanks')->attach('hello', 'note.txt', 'text/plain');
        $email->getHeaders()->addTextHeader('X-Order', '42');

        $sent = (new MailcandorTransport($mc))->send($email);

        $body = $this->sent();
        $this->assertSame('e7', $sent->getMessageId());
        $this->assertSame(['sam@example.test'], $body['to']);
        $this->assertSame(['boss@example.test'], $body['cc']);
        $this->assertSame(['log@acme.test'], $body['bcc']);
        $this->assertSame(['help@acme.test'], $body['reply_to']);
        $this->assertSame('"Acme" <hello@acme.test>', $body['from']);
        $this->assertSame('42', $body['headers']['X-Order']);
        $this->assertSame(base64_encode('hello'), $body['attachments'][0]['content']);
    }

    public function test_missing_key_is_refused(): void
    {
        putenv('MAILCANDOR_API_KEY');
        $this->expectException(\InvalidArgumentException::class);
        new Client;
    }
}
