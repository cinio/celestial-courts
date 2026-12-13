<?php

namespace App\Http\Requests\PaymentController;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * return_url: where the checkout sends the customer back to (the app, e.g.
 * celestialcourts://payment-return). Only the app's own schemes and the web
 * hosts in config/payments.php are allowed, so it can't send anyone elsewhere.
 */
class PayRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'return_url' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, Closure $fail) {
                if (!self::allowedReturnUrl((string) $value)) {
                    $fail('This return address is not allowed.');
                }
            }],
        ];
    }

    public static function allowedReturnUrl(string $url): bool
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (in_array($scheme, config('payments.return_schemes'), true)) {
            return true;
        }

        return in_array($scheme, ['http', 'https'], true)
            && in_array(strtolower((string) parse_url($url, PHP_URL_HOST)), config('payments.return_hosts'), true);
    }
}
