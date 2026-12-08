<?php

namespace App\Services;

class SupportMessagePrivacy
{
    public function redact(string $body): string
    {
        $body = preg_replace('/\b(?:AIza[0-9A-Za-z_-]{30,}|sk-[A-Za-z0-9_-]{16,}|\d+\|[A-Za-z0-9_-]{24,}|Bearer\s+[A-Za-z0-9._-]{12,})\b/iu',
            '[đã ẩn thông tin xác thực]', $body);

        return preg_replace('/((?:mật khẩu|password|api[\s_-]*key|token|otp|mã xác minh)\s*(?:=|:|là)\s*)\S+/iu',
            '$1[đã ẩn]', $body);
    }
}
