<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderPaymentReceipt;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PaymentReceiptVerificationService
{
    public function __construct(private RasterImage $raster, private PaymentReceiptOcr $ocr) {}

    /** @return array{OrderPaymentReceipt, OrderPayment} */
    public function submit(Order $order, User $customer, UploadedFile $file, bool $manualReview): array
    {
        abort_unless($order->user_id === $customer->id && ! $customer->is_admin, 404);
        if (! $order->payment?->acceptsTransferFor($order)) {
            $this->reject('Đơn không còn nhận biên lai chuyển khoản. Vui lòng liên hệ cửa hàng.');
        }

        $image = $this->raster->upload($file, 'receipt');
        $longest = max(imagesx($image), imagesy($image));
        if ($longest > 2400) {
            $image = imagescale($image, (int) round(imagesx($image) * 2400 / $longest), (int) round(imagesy($image) * 2400 / $longest)) ?: $image;
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);
        ob_start();
        imagepng($image);
        $bytes = (string) ob_get_clean();
        $digest = hash('sha256', $bytes);
        $path = 'payment-receipts/'.Str::uuid().'.png';
        $disk = Storage::disk('local');

        try {
            abort_unless($bytes !== '' && $disk->put($path, $bytes), 503);
            $text = $this->ocr->read($disk->path($path));

            [$receipt, $payment] = DB::transaction(function () use ($order, $customer, $digest, $path, $text, $manualReview) {
                $order = Order::where('user_id', $customer->id)->lockForUpdate()->findOrFail($order->id);
                $payment = $order->payment()->lockForUpdate()->firstOrFail();
                if (! $payment->acceptsTransferFor($order)) {
                    $this->reject('Đơn không còn nhận biên lai chuyển khoản. Vui lòng liên hệ cửa hàng.');
                }

                $receipt = OrderPaymentReceipt::where('image_digest', $digest)->first();
                if ($receipt) {
                    if ($receipt->order_id !== $order->id || ! $manualReview || $receipt->rejected_at
                        || $payment->latestReceipt()->first()?->id !== $receipt->id) {
                        $this->reject('Ảnh giao dịch này đã được gửi. Vui lòng chọn ảnh khác nếu cần gửi lại.');
                    }
                    $receipt->update(['manual_review' => true]);
                } else {
                    $assessment = $this->assess($text, $payment);
                    $transactionUsed = $assessment['ocr_transaction_digest'] !== null
                        && OrderPayment::where('bank_transaction_digest', $assessment['ocr_transaction_digest'])
                            ->where('order_id', '!=', $order->id)->exists();
                    if ($transactionUsed) {
                        $this->reject('Mã giao dịch trong ảnh đã được đối soát cho một đơn khác.');
                    }
                    $receipt = $payment->receipts()->create($assessment + [
                        'path' => $path, 'image_digest' => $digest, 'uploaded_at' => now(), 'manual_review' => $manualReview,
                    ]);
                    $order->recordEvent('payment_receipt_uploaded', $customer, 'customer', $order->status);
                }

                if ($receipt->result === 'matched' && $this->demoEnabled($order, $payment)) {
                    $payment->update(['status' => 'paid', 'reported_at' => $payment->reported_at ?? now(), 'verified_at' => now()]);
                    $order->recordEvent('payment_demo_verified', null, 'system', $order->status);
                } elseif (($receipt->result === 'matched' || $receipt->manual_review) && $payment->status === 'awaiting_transfer') {
                    $payment->update(['status' => 'awaiting_verification', 'reported_at' => now()]);
                }

                return [$receipt, $payment];
            }, 3);
        } catch (Throwable $error) {
            $disk->delete($path);
            if ($error instanceof UniqueConstraintViolationException
                && str_contains($error->getMessage(), 'order_payment_receipts_image_digest_unique')) {
                $this->reject('Ảnh giao dịch này đã được gửi. Vui lòng chọn ảnh khác nếu cần gửi lại.');
            }
            throw $error;
        }

        if ($receipt->path !== $path) {
            $disk->delete($path);
        }

        return [$receipt, $payment];
    }

    public function preview(OrderPaymentReceipt $receipt): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($receipt->path), 404);

        return $disk->response($receipt->path, 'bien-lai.png', [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
        ]);
    }

    public function rejectByAdmin(int $id, int $receiptId, User $admin): void
    {
        abort_unless($admin->is_admin, 404);
        DB::transaction(function () use ($id, $receiptId, $admin) {
            $order = Order::lockForUpdate()->findOrFail($id);
            $payment = $order->payment()->lockForUpdate()->firstOrFail();
            $receipt = $payment->receipts()->lockForUpdate()->findOrFail($receiptId);
            if ($receipt->rejected_at) {
                return;
            }
            if (! $payment->acceptsTransferFor($order) || $payment->latestReceipt()->first()?->id !== $receipt->id) {
                $this->reject('Biên lai này không còn chờ xử lý.');
            }

            $receipt->update(['rejected_by' => $admin->id, 'rejected_at' => now()]);
            $payment->update(['status' => 'awaiting_transfer']);
            $order->recordEvent('payment_receipt_rejected', $admin, 'admin', $order->status);
        }, 3);
    }

    private function assess(string $text, OrderPayment $payment): array
    {
        $lines = preg_split('/\R/u', str_replace('₫', ' VND ', $text));
        $text = implode("\n", array_map(static fn ($line) => strtoupper(Str::ascii($line, 'vi')), $lines));
        $amounts = [];
        preg_match_all('/^\h*(?:SO TIEN(?: GIAO DICH| CHUYEN KHOAN| CHUYEN| THANH TOAN)?|TRANSFER AMOUNT|AMOUNT)\h*[:=]?\s*(?:VND\h*)?([0-9][0-9., ]*)\h*(?:VND|DONG|D)?\h*$/m', $text, $matches);
        foreach ($matches[1] as $candidate) {
            $candidate = trim($candidate);
            if (preg_match('/^(?:[0-9]{1,15}|[0-9]{1,3}(?:[., ][0-9]{3}){1,4})$/D', $candidate)) {
                $amounts[] = (int) str_replace(['.', ',', ' '], '', $candidate);
            }
        }
        $amounts = array_unique($amounts);
        $amount = count($amounts) === 1 ? reset($amounts) : null;

        preg_match_all('/^\h*(?:(?:NOI DUNG(?: CHUYEN KHOAN| GIAO DICH)?|TRANSFER NOTE|DESCRIPTION|REFERENCE)\h*[:=]?\s*)?(S[ ._-]*N[ ._-]*K[A-Z0-9 ._-]{1,76})\h*$/m', $text, $references);
        $references = array_values(array_unique(array_map($this->normalizeReference(...), $references[1])));
        $reference = count($references) === 1 && strlen($references[0]) <= 40 ? $references[0] : null;
        $expected = $this->normalizeReference($payment->reference);
        preg_match('/^\h*(?:MA GIAO DICH|TRANSACTION ID|TRANSACTION CODE)\h*[:=]?\s*([A-Z0-9_.-]{4,100})\h*$/m', $text, $transaction);
        preg_match('/^\h*(?:SO TAI KHOAN NHAN|TAI KHOAN NHAN|RECIPIENT ACCOUNT)\h*[:=]?\s*([0-9][0-9 ]{3,40})\h*$/m', $text, $recipient);
        preg_match('/^\h*(?:NGAN HANG NHAN|RECIPIENT BANK)\h*[:=]?\s*([A-Z0-9][A-Z0-9 .&-]{1,99})\h*$/m', $text, $bank);
        preg_match('/^\h*(?:THOI GIAN(?: GIAO DICH)?|TRANSACTION TIME)\h*[:=]?\s*([0-9]{2}\/[0-9]{2}\/[0-9]{4} [0-9]{2}:[0-9]{2}(?::[0-9]{2})?)\h*$/m', $text, $timestamp);
        $snapshot = $payment->bank_snapshot;
        $result = match (true) {
            $amount === null => 'unreadable',
            $amount !== $payment->expected_amount => 'amount_mismatch',
            $reference !== $expected || $expected === '' => 'reference_mismatch',
            default => 'matched',
        };

        return [
            'ocr_amount' => $amount,
            'ocr_reference' => $reference,
            'ocr_transaction_digest' => isset($transaction[1]) ? hash('sha256', $transaction[1]) : null,
            'ocr_recipient_matches' => isset($recipient[1])
                ? str_replace(' ', '', $recipient[1]) === ($snapshot['account_number'] ?? null) : null,
            'ocr_bank_matches' => isset($bank[1])
                ? trim($bank[1]) === strtoupper(Str::ascii($snapshot['bank_name'] ?? '', 'vi')) : null,
            'ocr_observed_at' => $this->observedAt($timestamp[1] ?? null),
            'result' => $result,
        ];
    }

    private function observedAt(?string $value): ?CarbonImmutable
    {
        if ($value === null) {
            return null;
        }
        $format = strlen($value) === 16 ? '!d/m/Y H:i' : '!d/m/Y H:i:s';
        $date = DateTimeImmutable::createFromFormat($format, $value, new DateTimeZone('Asia/Ho_Chi_Minh'));
        if (! $date || DateTimeImmutable::getLastErrors() !== false || (int) $date->format('Y') < 2000
            || $date > now()->addDay()) {
            return null;
        }

        return CarbonImmutable::instance($date)->utc();
    }

    private function normalizeReference(?string $value): string
    {
        return preg_replace('/[ ._-]+/', '', strtoupper($value ?? ''));
    }

    private function demoEnabled(Order $order, OrderPayment $payment): bool
    {
        $database = config('payment.receipt_demo_database');

        return config('payment.receipt_demo_auto_approve') === true && app()->environment('qa', 'demo', 'testing')
            && is_string($database) && $database !== '' && $order->getConnection()->getDatabaseName() === $database
            && $payment->expected_amount === $order->total_price;
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['receipt' => $message]);
    }
}
