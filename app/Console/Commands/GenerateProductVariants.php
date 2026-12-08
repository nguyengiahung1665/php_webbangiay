<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\CacheService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class GenerateProductVariants extends Command
{
    protected $signature = 'products:generate-variants
        {--product= : Chỉ chạy cho 1 product_id cụ thể (bỏ trống = chạy hết)}
        {--force : Bổ sung biến thể thiếu; với --product chưa có đơn/giỏ, cập nhật biến thể legacy hiện hành}';

    protected $description = 'Tự sinh product_variants (size x màu) từ dữ liệu product_sizes/product_colors cũ';

    public function handle(): int
    {
        $productId = $this->option('product');
        if ($productId !== null && ! filter_var($productId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            $this->error('Giá trị --product phải là ID sản phẩm hợp lệ.');

            return self::INVALID;
        }

        $force = $this->option('force');
        $products = Product::query()->when($productId, fn ($query) => $query->whereKey($productId))->get(['id']);
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($products as $candidate) {
            try {
                [$product, $inserted, $refreshed, $skipReason] = DB::transaction(function () use ($candidate, $productId, $force) {
                    $product = Product::whereKey($candidate->id)->lockForUpdate()->firstOrFail();
                    if (! $force && $product->variants()->exists()) {
                        return [$product, 0, 0, 'đã có biến thể (dùng --force để xử lý dữ liệu legacy)'];
                    }

                    $refresh = false;
                    if ($force && $productId) {
                        // Cart additions lock the SKU before creating the cart item.
                        $product->variants()->withTrashed()->lockForUpdate()->get(['id']);
                        $refresh = ! $product->orderItems()->exists() && ! $product->cartItems()->exists();
                    }

                    $sizes = $product->sizes()->orderBy('id')->get();
                    $colors = $product->colors()->orderBy('id')->get();
                    if ($sizes->isEmpty() && $colors->isEmpty()) {
                        return [$product, 0, 0, 'không có size/màu cũ'];
                    }

                    [$inserted, $refreshed] = $this->generate($product, $sizes->all() ?: [null], $colors->all() ?: [null], $refresh);

                    return [$product, $inserted, $refreshed, null];
                }, 3);
            } catch (Throwable $exception) {
                report($exception);
                $this->error("Không thể sinh biến thể cho sản phẩm #{$candidate->id}. Các thay đổi của sản phẩm đã được hoàn tác.");

                return self::FAILURE;
            }

            if ($skipReason !== null) {
                $this->line("- [{$product->id}] {$product->name}: bỏ qua, {$skipReason}");
                $skipped++;

                continue;
            }

            if ($inserted || $refreshed) {
                CacheService::forgetProduct($product->slug);
            }
            $created += $inserted;
            $updated += $refreshed;
            $this->info("- [{$product->id}] {$product->name}: thêm {$inserted}, cập nhật {$refreshed} biến thể.");
        }

        $this->newLine();
        $this->info("Xong! Thêm {$created}, cập nhật {$updated} biến thể. Bỏ qua {$skipped} sản phẩm.");
        $this->warn('Lưu ý: số lượng tồn kho ở đây là ƯỚC LƯỢNG (min giữa size & màu), không phải số thật theo từng tổ hợp. Vào Admin kiểm tra và chỉnh lại cho đúng thực tế trước khi bán.');

        return self::SUCCESS;
    }

    private function generate(Product $product, array $sizes, array $colors, bool $refresh): array
    {
        $inserted = 0;
        $refreshed = 0;

        foreach ($sizes as $size) {
            foreach ($colors as $color) {
                $combination = ['size' => $size?->size, 'color_name' => $color?->color_name];
                $stock = $size && $color ? min($size->stock, $color->stock) : ($size?->stock ?? $color->stock);
                $attributes = [
                    'color_code' => $color?->color_code,
                    'stock' => $stock,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                ];

                $variant = $product->variants()->withTrashed()->where($combination)->first();
                if (! $variant) {
                    $product->variants()->create($combination + $attributes + [
                        'sku' => 'P'.$product->id.'-'.strtoupper(Str::random(12)),
                        'status' => $product->status,
                    ]);
                    $inserted++;
                } elseif ($refresh && $variant->status && ! $variant->trashed()) {
                    $variant->fill($attributes);
                    if ($variant->isDirty()) {
                        $variant->save();
                        $refreshed++;
                    }
                }
            }
        }

        return [$inserted, $refreshed];
    }
}
