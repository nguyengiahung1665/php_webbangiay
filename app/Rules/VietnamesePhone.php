<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class VietnamesePhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/\A(?:0|\+84)[0-9]{9,10}\z/', $value)) {
            $fail('Số điện thoại chưa đúng định dạng.');
        }
    }
}
