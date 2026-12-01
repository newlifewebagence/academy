<?php

namespace App\Rules;

use App\Support\VideoEmbed;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

class ValidVideoUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            VideoEmbed::parse((string) $value);
        } catch (InvalidArgumentException) {
            $fail('Lien YouTube ou Vimeo non reconnu.');
        }
    }
}
