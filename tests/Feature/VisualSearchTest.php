<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\VisualCatalogIndex;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VisualSearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_labeled_catalog_exact_and_resized_images_rank_the_correct_product(): void
    {
        [$product, $file] = $this->indexed('nike-air-zoom-pegasus-40.jpg');
        $this->indexed('adidas-samba-og.jpg');
        $this->post('/tim-bang-anh', ['photo' => UploadedFile::fake()->createWithContent('catalog.jpg', $file)])
            ->assertOk()->assertViewHas('products', fn ($items) => $items->first()?->id === $product->id);
        $downsampled = imagescale(imagecreatefromstring($file), 320);
        foreach (['imagepng' => 'png', 'imagewebp' => 'webp'] as $encoder => $extension) {
            ob_start();
            $encoder($downsampled);
            $bytes = ob_get_clean();
            $this->actingAs(User::factory()->create())->post('/tim-bang-anh', ['photo' => UploadedFile::fake()->createWithContent('resized.'.$extension, $bytes)])
                ->assertOk()->assertViewHas('products', fn ($items) => $items->first()?->id === $product->id);
        }
    }

    public function test_invalid_large_negative_and_stale_sources_are_excluded(): void
    {
        [$product, $file] = $this->indexed('nike-air-zoom-pegasus-40.jpg');
        $this->postJson('/tim-bang-anh', ['photo' => UploadedFile::fake()->createWithContent('icon.jpg', '<svg/>')])->assertUnprocessable();
        $this->postJson('/tim-bang-anh', ['photo' => UploadedFile::fake()->image('too-large.jpg')->size(6145)])->assertUnprocessable();
        $this->post('/tim-bang-anh', ['photo' => UploadedFile::fake()->image('blank.jpg')])
            ->assertOk()->assertViewHas('products', fn ($items) => $items->isEmpty());
        $image = UploadedFile::fake()->createWithContent('catalog.jpg', $file);
        $product->update(['status' => false]);
        $this->post('/tim-bang-anh', ['photo' => $image])->assertOk()->assertViewHas('products', fn ($items) => $items->isEmpty());
        $product->update(['status' => true, 'thumbnail' => 'products/missing.jpg']);
        $this->post('/tim-bang-anh', ['photo' => $image])->assertOk()->assertViewHas('products', fn ($items) => $items->isEmpty());
        $product->delete();
        $this->post('/tim-bang-anh', ['photo' => $image])->assertOk()->assertViewHas('products', fn ($items) => $items->isEmpty());
    }

    public function test_visual_search_is_rate_limited_and_does_not_store_uploads(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->image('photo.jpg');
        for ($attempt = 0; $attempt < 12; $attempt++) {
            $this->post('/tim-bang-anh', ['photo' => $file])->assertOk();
        }
        $this->post('/tim-bang-anh', ['photo' => $file])->assertTooManyRequests();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_admin_upload_and_hide_update_the_visual_index(): void
    {
        [$sample, $bytes] = $this->indexed('nike-air-zoom-pegasus-40.jpg');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $values = [
            'name' => 'Ảnh quản trị QA', 'price' => 500000, 'status' => 1, 'brand_id' => $sample->brand_id,
            'category_id' => $sample->category_id,
            'variants' => [['sku' => 'QA-VISUAL-ADMIN', 'stock' => 2, 'price' => 500000]],
        ];
        $this->post('/admin/san-pham', $values + ['thumbnail' => UploadedFile::fake()->createWithContent('qa.jpg', $bytes)])
            ->assertRedirect('/admin/san-pham');
        $created = Product::where('name', 'Ảnh quản trị QA')->firstOrFail();
        $this->assertDatabaseHas('product_visual_index', ['product_id' => $created->id, 'digest' => hash('sha256', $bytes)]);
        $values['variants'][0]['id'] = $created->variants()->value('id');
        $edit = '/admin/san-pham/'.$created->id.'/sua';
        $gallery = file_get_contents(storage_path('app/public/products/adidas-samba-og.jpg'));
        $this->post($edit, $values + ['images' => [UploadedFile::fake()->createWithContent('gallery.jpg', $gallery)]])
            ->assertRedirect('/admin/san-pham');
        $galleryId = $created->images()->sole()->id;
        $this->assertDatabaseHas('product_visual_index', ['product_id' => $created->id, 'product_image_id' => $galleryId, 'digest' => hash('sha256', $gallery)]);
        $this->post($edit, $values + ['delete_images' => [$galleryId], 'thumbnail' => UploadedFile::fake()->createWithContent('new.jpg', $gallery)])
            ->assertRedirect('/admin/san-pham');
        $this->assertDatabaseMissing('product_visual_index', ['product_id' => $created->id, 'product_image_id' => $galleryId]);
        $this->assertDatabaseHas('product_visual_index', ['product_id' => $created->id, 'product_image_id' => null, 'digest' => hash('sha256', $gallery)]);
        $this->assertDatabaseMissing('product_visual_index', ['product_id' => $created->id, 'digest' => hash('sha256', $bytes)]);
        $values['status'] = 0;
        $this->post($edit, $values)->assertRedirect('/admin/san-pham');
        $this->assertDatabaseMissing('product_visual_index', ['product_id' => $created->id]);
    }

    private function indexed(string $filename): array
    {
        $path = 'products/'.$filename;
        $bytes = file_get_contents(storage_path('app/public/'.$path));
        if (! $this->app->bound('visual.fixture.disk')) {
            Storage::fake('public');
            $this->app->instance('visual.fixture.disk', true);
        }
        Storage::disk('public')->put($path, $bytes);
        $brand = Brand::firstOrCreate(['slug' => 'qa-visual-brand'], ['name' => 'Nhãn QA', 'status' => true]);
        $category = Category::firstOrCreate(['slug' => 'qa-visual-category'], ['name' => 'Danh mục QA', 'status' => true]);
        $product = Product::create(['category_id' => $category->id, 'brand_id' => $brand->id, 'name' => $filename, 'slug' => 'qa-'.$filename,
            'status' => true, 'price' => 500000, 'thumbnail' => $path]);
        $product->variants()->create(['sku' => 'VISUAL-'.$filename, 'price' => 500000, 'stock' => 3, 'status' => true]);
        app(VisualCatalogIndex::class)->sync($product);

        return [$product, $bytes];
    }
}
