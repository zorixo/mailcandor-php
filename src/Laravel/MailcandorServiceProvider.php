<?php

namespace Mailcandor\Laravel;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Mailcandor\Client;

/**
 * Adds the "mailcandor" mail transport. In config/mail.php:
 *   'mailcandor' => ['transport' => 'mailcandor'],
 * and in .env: MAIL_MAILER=mailcandor, MAILCANDOR_API_KEY=mc_live_...
 */
class MailcandorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Client::class, fn () => new Client(
            (string) (config('services.mailcandor.key') ?: env('MAILCANDOR_API_KEY')),
            (string) (config('services.mailcandor.base_url') ?: 'https://api.mailcandor.com/v1'),
        ));
    }

    public function boot(): void
    {
        Mail::extend('mailcandor', fn () => new MailcandorTransport($this->app->make(Client::class)));
    }
}
