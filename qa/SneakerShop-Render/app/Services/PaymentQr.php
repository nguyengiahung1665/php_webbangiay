<?php

namespace App\Services;

use App\Models\OrderPayment;

class PaymentQr
{
    // QR Model 2 version 8-L, byte mode. The longest valid payment payload fits in 192 bytes.
    private const SIDE = 49;
    private const BLOCK_BYTES = 97;
    private const PARITY_BYTES = 24;

    public function image(OrderPayment $payment): ?string
    {
        $payload = $this->payload($payment);
        if ($payload === null || ! function_exists('imagepng')) {
            return null;
        }

        $modules = $this->matrix($payload);
        $scale = 5;
        $image = imagecreatetruecolor((self::SIDE + 8) * $scale, (self::SIDE + 8) * $scale);
        imagefill($image, 0, 0, 0xffffff);
        foreach ($modules as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $left = ($x + 4) * $scale;
                    $top = ($y + 4) * $scale;
                    imagefilledrectangle($image, $left, $top, $left + $scale - 1, $top + $scale - 1, 0x000000);
                }
            }
        }
        ob_start();
        imagepng($image);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }

    public function payload(OrderPayment $payment): ?string
    {
        $bank = $payment->bank_snapshot;
        $bin = $bank['vietqr_bin'] ?? '';
        $account = $bank['account_number'] ?? '';
        $reference = $payment->reference ?? '';
        if (! preg_match('/^[0-9]{6}$/D', $bin) || ! preg_match('/^[0-9]{4,30}$/D', $account)
            || ! preg_match('/^[A-Z0-9 -]{1,40}$/D', $reference) || $payment->expected_amount <= 0) {
            return null;
        }

        $beneficiary = $this->field('00', $bin).$this->field('01', $account);
        $routing = $this->field('00', 'A000000727').$this->field('01', $beneficiary).$this->field('02', 'QRIBFTTA');
        $body = '000201010212'.$this->field('38', $routing).'5303704'
            .$this->field('54', (string) $payment->expected_amount).'5802VN'
            .$this->field('62', $this->field('08', $reference)).'6304';
        $crc = 0xffff;
        foreach (unpack('C*', $body) as $byte) {
            $crc ^= $byte << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = (($crc << 1) ^ (($crc & 0x8000) ? 0x1021 : 0)) & 0xffff;
            }
        }

        return $body.sprintf('%04X', $crc);
    }

    private function field(string $id, string $value): string
    {
        return $id.sprintf('%02d', strlen($value)).$value;
    }

    private function matrix(string $payload): array
    {
        $last = self::SIDE - 1;
        $modules = array_fill(0, self::SIDE, array_fill(0, self::SIDE, null));
        for ($i = 0; $i < self::SIDE; $i++) {
            $modules[6][$i] = $modules[$i][6] = $i % 2 === 0;
        }
        foreach ([[3, 3], [$last - 3, 3], [3, $last - 3]] as [$x, $y]) {
            $this->target($modules, $x, $y, 4);
        }
        foreach ([[24, 6], [6, 24], [24, 24], [42, 24], [24, 42], [42, 42]] as [$x, $y]) {
            $this->target($modules, $x, $y, 2);
        }

        // BCH format information for L and mask 0, and version information for version 8.
        for ($i = 0; $i < 15; $i++) {
            $dark = (bool) ((0x77c4 >> $i) & 1);
            if ($i < 8) {
                $modules[$i < 6 ? $i : $i + 1][8] = $dark;
                $modules[8][$last - $i] = $dark;
            } else {
                $modules[8][$i === 8 ? 7 : 14 - $i] = $dark;
                $modules[self::SIDE - 15 + $i][8] = $dark;
            }
        }
        $modules[self::SIDE - 8][8] = true;
        for ($i = 0; $i < 18; $i++) {
            $x = self::SIDE - 11 + $i % 3;
            $y = intdiv($i, 3);
            $modules[$y][$x] = $modules[$x][$y] = (bool) ((0x085bc >> $i) & 1);
        }

        $data = $this->codewords($payload);
        $offset = 0;
        $up = true;
        for ($right = $last; $right > 0; $right -= 2) {
            if ($right === 6) {
                $right--;
            }
            for ($step = 0; $step < self::SIDE; $step++) {
                $y = $up ? $last - $step : $step;
                for ($x = $right; $x >= $right - 1; $x--) {
                    if ($modules[$y][$x] === null) {
                        $modules[$y][$x] = ($data[$offset++] === '1') !== (($x + $y) % 2 === 0);
                    }
                }
            }
            $up = ! $up;
        }

        return $modules;
    }

    private function target(array &$modules, int $x, int $y, int $radius): void
    {
        for ($row = max(0, $y - $radius); $row <= min(self::SIDE - 1, $y + $radius); $row++) {
            for ($column = max(0, $x - $radius); $column <= min(self::SIDE - 1, $x + $radius); $column++) {
                $distance = max(abs($row - $y), abs($column - $x));
                $modules[$row][$column] = $radius === 4 ? $distance !== 2 && $distance !== 4 : $distance !== 1;
            }
        }
    }

    private function codewords(string $payload): string
    {
        $data = '0100'.sprintf('%08b', strlen($payload));
        foreach (unpack('C*', $payload) as $byte) {
            $data .= sprintf('%08b', $byte);
        }
        $bytes = array_map('bindec', str_split($data.'0000', 8));
        for ($i = 0; count($bytes) < 2 * self::BLOCK_BYTES; $i++) {
            $bytes[] = $i % 2 === 0 ? 0xec : 0x11;
        }
        [$first, $second] = array_chunk($bytes, self::BLOCK_BYTES);
        $interleaved = '';
        foreach ([[$first, $second], [$this->parity($first), $this->parity($second)]] as [$left, $right]) {
            foreach ($left as $i => $byte) {
                $interleaved .= sprintf('%08b%08b', $byte, $right[$i]);
            }
        }

        return $interleaved;
    }

    private function parity(array $block): array
    {
        $generator = [1];
        $root = 1;
        for ($i = 0; $i < self::PARITY_BYTES; $i++) {
            $next = [...$generator, 0];
            foreach ($generator as $j => $coefficient) {
                $next[$j + 1] ^= $this->multiply($coefficient, $root);
            }
            $generator = $next;
            $root = $this->multiply($root, 2);
        }
        $remainder = [...$block, ...array_fill(0, self::PARITY_BYTES, 0)];
        foreach ($block as $i => $_) {
            $factor = $remainder[$i];
            foreach ($generator as $j => $coefficient) {
                $remainder[$i + $j] ^= $this->multiply($factor, $coefficient);
            }
        }

        return array_slice($remainder, self::BLOCK_BYTES);
    }

    private function multiply(int $a, int $b): int
    {
        $value = 0;
        for (; $b; $b >>= 1) {
            if ($b & 1) {
                $value ^= $a;
            }
            $a = ($a << 1) ^ (($a & 0x80) ? 0x11d : 0);
        }

        return $value;
    }
}
