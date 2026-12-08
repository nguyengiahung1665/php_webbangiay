<?php

namespace App\Services;

use App\Models\Product;
use GdImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class VisualCatalogIndex
{
    public function __construct(private RasterImage $raster) {}

    public function sync(Product $product): void
    {
        if (! Schema::hasTable('product_visual_index')) {
            return;
        }
        DB::table('product_visual_index')->where('product_id', $product->id)->delete();
        if (! $product->status || $product->trashed()) {
            return;
        }

        $sources = $product->images()->orderBy('id')->get(['id', 'image'])
            ->map(fn ($image) => [$image->id, $image->image])->prepend([null, $product->thumbnail]);
        $rows = [];
        foreach ($sources as [$imageId, $source]) {
            $bytes = $this->localBytes($source);
            $image = $bytes === null ? null : $this->raster->decode($bytes);
            if ($image) {
                $features = $this->features($image);
                $rows[] = ['product_id' => $product->id, 'product_image_id' => $imageId, 'source_path' => $source,
                    'digest' => hash('sha256', $bytes), 'edges' => $features['edges'], 'colors' => $features['colors']];
            }
        }
        if ($rows) {
            DB::table('product_visual_index')->insert($rows);
        }
    }

    public function remove(int $productId): void
    {
        if (Schema::hasTable('product_visual_index')) {
            DB::table('product_visual_index')->where('product_id', $productId)->delete();
        }
    }

    public function search(GdImage $image, string $digest): array
    {
        $query = $this->features($image);
        $rows = DB::table('product_visual_index as vi')
            ->join('products as p', 'p.id', '=', 'vi.product_id')
            ->leftJoin('product_images as pi', 'pi.id', '=', 'vi.product_image_id')
            ->where('p.status', true)->whereNull('p.deleted_at')
            ->where(function ($sources) {
                $sources->where(fn ($thumb) => $thumb->whereNull('vi.product_image_id')->whereColumn('p.thumbnail', 'vi.source_path'))
                    ->orWhere(fn ($gallery) => $gallery->whereColumn('pi.product_id', 'p.id')->whereColumn('pi.image', 'vi.source_path'));
            })
            ->whereExists(function ($variants) {
                $variants->selectRaw('1')->from('product_variants as pv')->whereColumn('pv.product_id', 'p.id')
                    ->where('pv.status', true)->where('pv.stock', '>', 0)->whereNull('pv.deleted_at');
            })
            ->select('vi.product_id', 'vi.digest', 'vi.edges', 'vi.colors')->cursor();

        $matched = [];
        foreach ($rows as $row) {
            if ($row->digest === $digest) {
                $score = -1;
            } else {
                $edges = substr_count($query['edges'] ^ $row->edges, "\x01") / 144;
                $colors = $this->colorDistance($query['colors'], $row->colors);
                if ($edges > 0.14 || $colors > 0.12 || $edges + $colors > 0.19 || $query['detail'] < 10) {
                    continue;
                }
                $score = $edges + $colors;
            }
            $matched[$row->product_id] = min($matched[$row->product_id] ?? INF, $score);
        }
        if (in_array(-1, $matched, true)) {
            $matched = array_filter($matched, fn ($score) => $score === -1);
        }
        ksort($matched);
        asort($matched, SORT_NUMERIC);

        return array_slice(array_keys($matched), 0, 12);
    }

    private function features(GdImage $image): array
    {
        $edgeImage = $this->sample($image, 9);
        $light = [];
        for ($y = 0; $y < 9; $y++) {
            for ($x = 0; $x < 9; $x++) {
                [$r, $g, $b] = $this->rgb($edgeImage, $x, $y);
                $light[$y][$x] = (int) (0.299 * $r + 0.587 * $g + 0.114 * $b);
            }
        }
        $edges = '';
        $detail = 0;
        for ($y = 0; $y < 9; $y++) {
            for ($x = 0; $x < 9; $x++) {
                foreach ([[$x + 1, $y], [$x, $y + 1]] as [$nextX, $nextY]) {
                    if ($nextX < 9 && $nextY < 9) {
                        $delta = $light[$y][$x] - $light[$nextY][$nextX];
                        $edges .= $delta > 4 ? '1' : '0';
                        $detail += abs($delta) > 10 ? 1 : 0;
                    }
                }
            }
        }
        $colorImage = $this->sample($image, 4);
        $colors = '';
        for ($y = 0; $y < 4; $y++) {
            for ($x = 0; $x < 4; $x++) {
                $colors .= pack('C*', ...$this->rgb($colorImage, $x, $y));
            }
        }

        return ['edges' => $edges, 'colors' => base64_encode($colors), 'detail' => $detail];
    }

    private function sample(GdImage $image, int $side): GdImage
    {
        $sample = imagecreatetruecolor($side, $side);
        imagefill($sample, 0, 0, 0xffffff);
        imagecopyresampled($sample, $image, 0, 0, 0, 0, $side, $side, imagesx($image), imagesy($image));

        return $sample;
    }

    private function rgb(GdImage $image, int $x, int $y): array
    {
        $color = imagecolorat($image, $x, $y);
        return [($color >> 16) & 255, ($color >> 8) & 255, $color & 255];
    }

    private function colorDistance(string $left, string $right): float
    {
        $left = base64_decode($left);
        $right = base64_decode($right);
        $distance = 0;
        for ($i = 0; $i < 48; $i++) {
            $distance += abs(ord($left[$i]) - ord($right[$i]));
        }
        return $distance / (48 * 255);
    }

    private function localBytes(?string $source): ?string
    {
        if (! $source || str_contains($source, '://')) {
            return null;
        }
        $source = str_replace('\\', '/', ltrim($source, '/'));
        $source = preg_replace('~^(?:public/|storage/)+~', '', $source);
        if (! preg_match('~^products/[a-z0-9/_.-]+$~iD', $source)) {
            return null;
        }
        $root = realpath(Storage::disk('public')->path('products'));
        $path = realpath(Storage::disk('public')->path($source));
        if (! $root || ! $path || ! str_starts_with($path, $root.DIRECTORY_SEPARATOR)
            || ! is_file($path) || filesize($path) > 6_291_456) {
            return null;
        }
        return file_get_contents($path) ?: null;
    }
}
