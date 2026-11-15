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

Areas: `emails` (send, get, list, update, cancel, check), `batch` (send), `domains` (create, list, get, verify, health), `apiKeys` (create, list), `receiving` (list, get, attachments, attachment), `webhooks` (create, list, get, update, remove, rotateSecret, messages, attempts, replay), `suppressions`, `reviews`, `whoami()`, `usage()`.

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

## Development

```bash
composer install
vendor/bin/phpunit
```
