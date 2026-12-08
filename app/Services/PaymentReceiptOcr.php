<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\Exception\ExceptionInterface;

class PaymentReceiptOcr
{
    public function read(string $path): string
    {
        $binary = config('payment.receipt_ocr_binary');
        if (! is_string($binary) || $binary === '') {
            return '';
        }

        try {
            $result = Process::timeout(10)->run([
                $binary, $path, 'stdout', '-l', config('payment.receipt_ocr_languages'), '--psm', '11',
            ]);
        } catch (ExceptionInterface) {
            return '';
        }

        return $result->successful() ? mb_scrub(substr($result->output(), 0, 16_384), 'UTF-8') : '';
    }
}
