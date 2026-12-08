<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Product;
class PublicCatalogSeeder extends Seeder
{
    public function run(): void
    {
        if (!Product::query()->exists()) {
            $this->call([CategorySeeder::class, BrandSeeder::class, ProductSeeder::class]);
        }
    }
}
