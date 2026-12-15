<?php

namespace App\Rules;

use App\Support\Turnstile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The Turnstile token must be accepted by Cloudflare.
 */
class ValidTurnstileToken implements ValidationRule
{
    public function __construct(private Turnstile $turnstile, private ?string $ipAddress) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->turnstile->verify($value, $this->ipAddress)) {
            $fail("We couldn't check that you're a person. Please try again.");
        }
    }
}
