<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Confere o token do Cloudflare Turnstile no servidor. Só é usada quando a chave
 * secreta está configurada (localmente, as chaves de teste da Cloudflare).
 */
final readonly class Turnstile implements ValidationRule
{
    public const string VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(
        private string $secretKey,
        private ?string $ip = null,
    ) {}

    public static function isEnabled(): bool
    {
        return filled(config('services.turnstile.secret_key')) && filled(config('services.turnstile.site_key'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '' || ! $this->verify($value)) {
            $fail(__('forms.public.turnstile_failed'));
        }
    }

    private function verify(string $token): bool
    {
        try {
            $response = Http::asForm()->timeout(5)->retry(2, 200, throw: false)->post(self::VERIFY_URL, array_filter([
                'secret' => $this->secretKey,
                'response' => $token,
                'remoteip' => $this->ip,
            ]));
        } catch (ConnectionException) {
            return false;
        }

        return $response->successful() && $response->json('success') === true;
    }
}
