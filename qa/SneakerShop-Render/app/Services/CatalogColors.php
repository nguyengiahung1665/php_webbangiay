<?php

namespace App\Services;

use App\Models\ProductVariant;
use Illuminate\Support\Collection;

class CatalogColors
{
    private const ALIASES = [
        'black' => ['#000000', ['Đen', 'Black']],
        'white' => ['#FFFFFF', ['Trắng', 'White']],
        'blue' => ['#2563EB', ['Xanh dương', 'Blue']],
        'red' => ['#EF4444', ['Đỏ', 'Red']],
        'green' => ['#16A34A', ['Xanh lá', 'Green']],
        'navy' => ['#1E3A5F', ['Xanh navy', 'Navy']],
        'beige' => ['#D6C7A1', ['Be', 'Beige']],
    ];

    public function adminPalette(): array
    {
        return array_merge(array_values(self::ALIASES), [
            ['#808080', ['Xám', 'Gray', 'Grey']],
            ['#F5F5DC', ['Kem', 'Cream']],
            ['#795548', ['Nâu', 'Brown']],
            ['#F472B6', ['Hồng', 'Pink']],
            ['#7C3AED', ['Tím', 'Purple']],
            ['#F59E0B', ['Vàng', 'Yellow']],
            ['#F97316', ['Cam', 'Orange']],
        ]);
    }

    public function mentionedIn(string $question): ?array
    {
        $aliases = self::ALIASES;
        uasort($aliases, fn ($a, $b) => mb_strlen($b[1][0]) <=> mb_strlen($a[1][0]));
        foreach ($aliases as [, $names]) {
            foreach ($names as $name) {
                $plain = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($name));
                if (preg_match('/\b'.preg_quote($plain, '/').'\b/', $question)) {
                    return ['label' => $names[0], 'names' => $names];
                }
            }
        }

        return null;
    }

    public function options(): Collection
    {
        $colors = ProductVariant::query()->sellable()
            ->whereHas('product', fn ($product) => $product->active())
            ->whereNotNull('color_name')->where('color_name', '!=', '')
            ->select('color_name', 'color_code')->distinct()->orderBy('color_name')->get();
        $duplicates = $colors->countBy('color_name');

        $options = $colors->map(function ($color) use ($duplicates) {
            $code = strtoupper((string) $color->color_code);
            $swatch = preg_match('/^#[0-9A-F]{6}$/D', $code) ? $code : '#E5E5E5';
            foreach (self::ALIASES as $key => [$hex, $names]) {
                if ($code === $hex && in_array($color->color_name, $names, true)) {
                    return ['value' => 'alias:'.$key, 'label' => $names[0], 'swatch' => $swatch, 'color_name' => $color->color_name];
                }
            }

            $isDuplicate = $duplicates[$color->color_name] > 1;
            return [
                'value' => $isDuplicate ? 'shade:'.($color->color_code ?? '').':'.$color->color_name : $color->color_name,
                'label' => $color->color_name.($isDuplicate && $code ? ' · '.$code : ''),
                'swatch' => $swatch,
                'color_name' => $color->color_name,
            ];
        })->unique('value')->values();
        $labels = $options->countBy('label');

        return $options->map(function (array $option) use ($labels) {
            if ($labels[$option['label']] > 1) {
                $option['label'] .= ' · '.$option['swatch'];
            }

            return $option;
        });
    }

    public function filter($query, string $choice)
    {
        if (str_starts_with($choice, 'alias:') && isset(self::ALIASES[substr($choice, 6)])) {
            [$code, $names] = self::ALIASES[substr($choice, 6)];
            return $query->whereIn('color_name', $names)->where('color_code', $code);
        }

        if (str_starts_with($choice, 'shade:')) {
            $parts = explode(':', $choice, 3);
            if (count($parts) === 3) {
                return $query->where('color_name', $parts[2])->where('color_code', $parts[1] ?: null);
            }
        }

        return $query->where('color_name', $choice);
    }
}
