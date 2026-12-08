<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CatalogAssistant
{
    private const BUDGET_NUMBER = '(\d{1,3}(?:[.,]\d{3}){1,3}|\d{1,12}(?:[.,]\d{1,2})?)';
    private const BUDGET_UNIT = '(trieu|tr|nghin|ngan|k|vnd|dong)?';

    public function __construct(private CatalogColors $colors) {}

    public function search(string $question): ?array
    {
        if (preg_match('/\b(?:thoi tiet|chinh tri|giai toan|lap trinh|bong da hom nay|tin tuc|chatgpt)\b/', $question)) {
            return null;
        }

        $brand = $this->mentioned(Brand::active()->get(['id', 'name']), $question);
        $category = $this->mentioned(Category::active()->get(['id', 'name']), $question);
        $color = $this->colors->mentionedIn($question);
        $sizePair = preg_match('/\b(?:size|co|kich co)\s+(\d{1,2}(?:[.,]\d)?)\b/', $question, $sizeMatch);
        $size = $sizePair ? str_replace(',', '.', $sizeMatch[1]) : null;
        $sale = (bool) preg_match('/\b(?:sale|giam gia|khuyen mai|uu dai)\b/', $question);
        [$minimum, $maximum, $pricePhrase, $priceText] = $this->budget($question);
        $shopping = (bool) preg_match('/\b(?:giay|sneaker|sneakers|sku|san pham|sneakershop)\b/', $question);
        if (! $brand && ! $category && ! $shopping && $size === null && ! $sale) {
            return null;
        }

        $description = array_filter([$brand?->name, $category?->name, $color['label'] ?? null,
            $size ? 'size '.$size : null, $pricePhrase, $sale ? 'đang giảm giá' : null]);
        $specific = $priceText === null ? $question : str_replace($priceText, ' ', $question);
        if ($sizePair) {
            $specific = str_replace($sizeMatch[0], ' ', $specific);
        }
        foreach ([$brand?->name, $category?->name, ...($color['names'] ?? [])] as $name) {
            if ($name) {
                $specific = preg_replace('/\b'.preg_quote(Str::lower(Str::ascii($name)), '/').'\b/', ' ', $specific);
            }
        }
        $specific = preg_replace('/\b(?:cho|chon|minh|toi|ban|muon|co|mua|can|tim|giup|giay|sneakers?|hang|cot|mau|size|kich|gia|max|re|tot|de|nhe|vui|long|xin|hoi|nao|khong|bao|nhieu|dang|giam|sale|khuyen|mai|uu|dai|san|pham|tu|van|nhung|doi|con|het|luong|ton|phu|hop|mon|loai|thuong|hieu|a|voi|cua|shop|sneakershop)\b/', ' ', $specific);
        preg_match_all('/\b[a-z0-9-]{2,}\b/', $specific, $terms);
        $keywords = array_slice(array_values(array_unique($terms[0])), 0, 6);

        $query = ProductVariant::sellable()->with(['product.brand'])
            ->whereHas('product', function ($product) use ($brand, $category, $keywords) {
                $product->active()
                    ->when($brand, fn ($item) => $item->where('brand_id', $brand->id))
                    ->when($category, fn ($item) => $item->where('category_id', $category->id));
                foreach ($keywords as $word) {
                    $product->where('name', 'like', '%'.$word.'%');
                }
            });
        if ($color) {
            $query->whereIn('color_name', $color['names']);
        }
        $price = 'COALESCE(sale_price, price)';
        $query->when($size !== null, fn ($rows) => $rows->where('size', $size))
            ->when($minimum !== null, fn ($rows) => $rows->whereRaw($price.' >= ?', [$minimum]))
            ->when($maximum !== null, fn ($rows) => $rows->whereRaw($price.' <= ?', [$maximum]))
            ->when($sale, fn ($rows) => $rows->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price'));
        $products = $query->orderByRaw($price)->orderBy('id')->limit(6)->get()->map(fn ($variant) => [
            'name' => $variant->product->name, 'brand' => $variant->product->brand?->name,
            'size' => $variant->size, 'color' => $variant->color_name, 'price' => $variant->final_price,
            'stock' => $variant->stock, 'url' => route('products.show', $variant->product->slug, absolute: false),
        ])->all();

        if ($keywords) {
            $description[] = implode(' ', $keywords);
        }

        return [$description ? ' · '.implode(' · ', $description) : '', $products];
    }

    private function mentioned(Collection $values, string $text): mixed
    {
        return $values->sortByDesc(fn ($entry) => mb_strlen($entry->name))->first(
            fn ($entry) => preg_match('/\b'.preg_quote(Str::lower(Str::ascii($entry->name)), '/').'\b/', $text)
        );
    }

    private function budget(string $question): array
    {
        $amount = self::BUDGET_NUMBER.'\s*'.self::BUDGET_UNIT;
        if (preg_match('/\b(?:tu|khoang)\s+'.$amount.'\s*(?:den|toi|-)\s*'.$amount.'\b/', $question, $range)) {
            $unit = $range[4] ?? '';
            $minimum = $this->amount($range[1], $range[2] ?: $unit);
            $maximum = $this->amount($range[3], $unit ?: $range[2]);

            return [$minimum, $maximum, 'từ '.$this->format($minimum).' đến '.$this->format($maximum), $range[0]];
        }
        if (! preg_match('/\b(duoi|toi da|khong qua|tren|tu|toi thieu|tam|khoang)\s+'.$amount.'\b/', $question, $match)) {
            return [null, null, null, null];
        }

        $value = $this->amount($match[2], $match[3] ?? '');
        $display = $this->format($value);

        return match ($match[1]) {
            'duoi' => [null, $value - 1, 'dưới '.$display, $match[0]],
            'tren' => [$value + 1, null, 'trên '.$display, $match[0]],
            'tu', 'toi thieu' => [$value, null, 'từ '.$display, $match[0]],
            default => [null, $value, 'đến '.$display, $match[0]],
        };
    }

    private function amount(string $number, string $unit): int
    {
        if (preg_match('/^\d{1,3}(?:[.,]\d{3})+$/D', $number)) {
            $number = str_replace([',', '.'], '', $number);
        }
        return (int) min(PHP_INT_MAX - 2048, round((float) str_replace(',', '.', $number) * match ($unit) {
            'trieu', 'tr' => 1_000_000,
            'nghin', 'ngan', 'k' => 1_000,
            default => 1,
        }));
    }

    private function format(int $value): string
    {
        return number_format($value, thousands_separator: '.').'₫';
    }
}
