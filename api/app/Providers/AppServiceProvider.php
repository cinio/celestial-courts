<?php

namespace App\Providers;

use App\Models\User;
use App\Payments\FakeGateway;
use App\Payments\PaymentGateway;
use App\Payments\PayMongoGateway;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Online payments: PAYMENT_GATEWAY picks the gateway (config/payments.php).
        $this->app->singleton(PaymentGateway::class, function () {
            $gateway = config('payments.gateway');

            if ($gateway === 'fake' && $this->app->isProduction()) {
                throw new \RuntimeException('The fake payment gateway cannot be used in production. Set PAYMENT_GATEWAY=paymongo.');
            }

            return match ($gateway) {
                'paymongo' => new PayMongoGateway(),
                'fake' => new FakeGateway(),
                default => throw new \RuntimeException("Unknown payment gateway \"{$gateway}\"."),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Admins can do anything a policy allows anyone to do.
        Gate::before(fn (User $user) => $user->isAdmin() ? true : null);
    }
}
