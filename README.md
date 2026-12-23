# Mailcandor for PHP and Laravel

Official PHP SDK and Laravel mail driver for the [Mailcandor](https://mailcandor.com) email API. PHP 8.1+.

```bash
composer require mailcandor/mailcandor-php
```

## PHP

```php
$mailcandor = new Mailcandor\Client('mc_live_...'); // or set MAILCANDOR_API_KEY

$email = $mailcandor->emails->send([
    'from' => 'Acme <hello@acme.com>',
    'to' => 'sam@example.com',
    'subject' => 'Your login code',
    'html' => '<p>Your code is <b>481 203</b></p>',
    'replyTo' => 'support@acme.com',
    'scheduledAt' => 'in 1 hour', // optional, up to 30 days
]);
```

Errors throw `Mailcandor\MailcandorException` with `->type`, `->field` and `->status`.

Areas: `emails` (send, get, list, update, cancel, check), `batch` (send), `domains` (create, list, get, verify, health, remove), `apiKeys` (create, list, remove), `receiving` (list, get, attachments, attachment), `webhooks` (create, list, get, update, remove, rotateSecret, messages, attempts, replay), `audiences` (create, list, get, remove), `topics` (create, list, get, update, remove), `contacts` (the same as topics, with the audience id first), `broadcasts` (also `send`), `templates`, `suppressions`, `reviews`, `auditEvents` (list), `whoami()`, `usage()`.

## Broadcasts

```php
$audience = $mailcandor->audiences->create(['name' => 'Newsletter']);
$mailcandor->contacts->create($audience['id'], ['email' => 'sam@example.com', 'first_name' => 'Sam']);
$draft = $mailcandor->broadcasts->create([
    'audience_id' => $audience['id'],
    'from' => 'Acme <news@acme.com>',
    'subject' => 'Hi {{{FIRST_NAME|there}}}',
    'html' => '<p>News.</p><a href="{{{UNSUBSCRIBE_URL}}}">Unsubscribe</a>',
]);
$mailcandor->broadcasts->send($draft['id']); // or ['scheduled_at' => 'in 2 hours']
```

## Laravel

The service provider is auto-discovered. Add the mailer to `config/mail.php`:

```php
'mailers' => [
    'mailcandor' => ['transport' => 'mailcandor'],
],
```

and set in `.env`:

```
MAIL_MAILER=mailcandor
MAILCANDOR_API_KEY=mc_live_...
```

Every Mailable and Notification then goes out through the Mailcandor API, with cc, bcc, reply-to, custom headers and attachments.

## Verifying webhooks

```php
$event = Mailcandor\Webhook::verify($request->getContent(), $request->headers->all(), env('MAILCANDOR_WEBHOOK_SECRET'));
```

Full API reference: [docs.mailcandor.com](https://docs.mailcandor.com).

## Development

```bash
composer install
vendor/bin/phpunit
```
