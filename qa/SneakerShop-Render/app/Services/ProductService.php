<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductService
{
    /** @param array<int, array<string, mixed>> $variants */
    public function syncVariants(Product $product, array $variants): void
    {
        $retainedIds = [];

        foreach ($variants as $index => $attributes) {
            $variantId = Arr::get($attributes, 'id');
            $variant = $variantId
                ? $product->variants()->withTrashed()->lockForUpdate()->find($variantId)
                : new ProductVariant(['product_id' => $product->id]);

            if (! $variant) {
                throw ValidationException::withMessages([
                    "variants.$index.id" => ['Biến thể không thuộc sản phẩm này.'],
                ]);
            }

            $requestedSku = trim((string) ($attributes['sku'] ?? ''));
            if ($variant->exists && $requestedSku !== '' && $requestedSku !== $variant->sku) {
                throw ValidationException::withMessages([
                    "variants.$index.sku" => ['SKU đã cấp không thể thay đổi.'],
                ]);
            }
            $sku = $variant->exists ? $variant->sku : ($requestedSku !== '' ? $requestedSku : $this->newSku($product, $attributes));

            $skuExists = ProductVariant::withTrashed()
                ->where('sku', $sku)
                ->when($variant->exists, fn ($query) => $query->whereKeyNot($variant->id))
                ->exists();

            if ($skuExists) {
                throw ValidationException::withMessages([
                    "variants.$index.sku" => ['SKU này đã được dùng bởi một biến thể khác.'],
                ]);
            }

            $combinationExists = $product->variants()->withTrashed()
                ->where('size', $attributes['size'] ?? null)
                ->where('color_name', $attributes['color_name'] ?? null)
                ->when($variant->exists, fn ($query) => $query->whereKeyNot($variant->id))
                ->exists();

            if ($combinationExists) {
                throw ValidationException::withMessages([
                    "variants.$index.color_name" => ['Tổ hợp kích cỡ và màu này đã được sử dụng.'],
                ]);
            }

            $stock = (int) $attributes['stock'];
            if ($variant->exists && isset($attributes['stock_original'])) {
                $original = (int) $attributes['stock_original'];
                if ($stock === $original) {
                    $stock = $variant->stock;
                } elseif ($original !== $variant->stock) {
                    throw ValidationException::withMessages([
                        "variants.$index.stock" => ['Tồn kho vừa thay đổi. Hãy mở lại sản phẩm trước khi điều chỉnh tồn.'],
                    ]);
                }
            }

            $variant->fill([
                'sku' => $sku,
                'size' => $attributes['size'] ?? null,
                'color_name' => $attributes['color_name'] ?? null,
                'color_code' => $attributes['color_code'] ?? null,
                'stock' => $stock,
                'price' => $attributes['price'],
                'sale_price' => $attributes['sale_price'] ?? null,
                'status' => (bool) ($attributes['status'] ?? true),
            ]);
            if ($variant->exists && $variant->trashed()) {
                $variant->restore();
            }
            $variant->save();
            $retainedIds[] = $variant->id;
        }

        $product->variants()->whereNotIn('id', $retainedIds)->update(['status' => false]);
    }

    private function newSku(Product $product, array $attributes): string
    {
        $part = static function (mixed $value, string $fallback): string {
            $ascii = strtoupper(Str::ascii((string) $value));
            $label = trim(substr((string) preg_replace('/[^A-Z0-9]+/', '-', $ascii), 0, 18), '-');

            return $label !== '' ? $label : $fallback;
        };
        $base = 'SP-'.$product->getKey().'-'.$part($attributes['size'] ?? null, 'NOSIZE').'-'.$part($attributes['color_name'] ?? null, 'NOCOLOR');
        // The caller holds the product row lock while syncing its variants.
        $sku = $base;
        for ($suffix = 2; ProductVariant::withTrashed()->where('sku', $sku)->exists(); $suffix++) {
            $sku = $base.'-'.$suffix;
        }

        return $sku;
    }

    public function deactivate(Product $product): void
    {
        Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
        $product->variants()->update(['status' => false]);
        $product->update(['status' => false]);
        $product->delete();
    }
}
