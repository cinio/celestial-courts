<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Register this API's webhook with PayMongo (once per environment), then
 * put the secret it prints into PAYMONGO_WEBHOOK_SECRET.
 */
class RegisterPayMongoWebhook extends Command
{
    protected $signature = 'payments:paymongo-webhook {url : Public HTTPS address of POST /api/webhooks/paymongo}';

    protected $description = 'Register the PayMongo webhook and print its signing secret';

    public function handle(): int
    {
        $key = (string) config('payments.paymongo.secret_key');

        if ($key === '') {
            $this->error('Add PAYMONGO_SECRET_KEY to .env first.');

            return self::FAILURE;
        }

        $response = Http::baseUrl(config('payments.paymongo.url'))
            ->withBasicAuth($key, '')
            ->acceptJson()
            ->asJson()
            ->post('/v1/webhooks', ['data' => ['attributes' => [
                'url' => $this->argument('url'),
                'events' => ['checkout_session.payment.paid', 'payment.paid', 'payment.failed', 'payment.refund.updated'],
            ]]]);

        if (!$response->successful()) {
            $this->error('PayMongo refused: ' . json_encode($response->json('errors') ?? $response->body()));

            return self::FAILURE;
        }

        $this->info('Webhook ' . $response->json('data.id') . ' registered.');
        $this->line('Add this to the API .env, then restart:');
        $this->line('PAYMONGO_WEBHOOK_SECRET=' . $response->json('data.attributes.secret_key'));

        return self::SUCCESS;
    }
}
