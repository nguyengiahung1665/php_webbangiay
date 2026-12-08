<?php

declare(strict_types=1);

use App\Services\RasterImage;
use App\Services\VisualCatalogIndex;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require __DIR__.'/../../upgrade/verify.php';
if ($connection->getDatabaseName() !== 'sneakershop_upgrade_http') throw new RuntimeException('HTTP QA only.');

$index = app(VisualCatalogIndex::class);
$raster = app(RasterImage::class);
$annotations = DB::table('product_visual_index')->join('products', 'products.id', '=', 'product_visual_index.product_id')
    ->where('products.status', true)->whereNull('products.deleted_at')
    ->select('product_id', 'source_path', 'slug')->distinct()->get();
$rows = [];
foreach ($annotations as $sample) {
    $path = preg_replace('~^(?:public/|storage/)+~', '', $sample->source_path);
    $bytes = Storage::disk('public')->get($path);
    $image = $raster->decode($bytes);
    if (! $image) continue;
    $resized = imagescale($image, max(40, (int) (imagesx($image) * .6)));
    imagefilter($resized, IMG_FILTER_BRIGHTNESS, -5);
    ob_start();
    imagejpeg($resized, null, 70);
    $modified = ob_get_clean();
    foreach (['gốc' => $bytes, 'thu nhỏ và nén JPEG' => $modified] as $format => $input) {
        $matches = $index->search($raster->decode($input), hash('sha256', $input));
        $rows[] = ['type' => $format, 'expected' => $sample->slug, 'first_id' => $matches[0] ?? null,
            'top1' => ($matches[0] ?? null) === $sample->product_id, 'in_results' => in_array($sample->product_id, $matches, true)];
    }
}
foreach ([0xff4488, 0x0066cc] as $color) {
    $image = imagecreatetruecolor(320, 320);
    imagefill($image, 0, 0, $color);
    $matches = $index->search($image, 'negative');
    $rows[] = ['type' => 'âm tính một màu', 'expected' => null, 'first_id' => $matches[0] ?? null, 'top1' => $matches === [], 'in_results' => $matches === []];
}
file_put_contents(__DIR__.'/image-benchmark.json', json_encode($rows, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
echo count(array_filter($rows, fn ($row) => $row['top1'])).'/'.count($rows)."\n";
