<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductAsset;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Bundle contents in the manager. Runs on an in-memory SQLite database with only the tables it needs
 * (the full set of migrations is MySQL-only): php -d extension=pdo_sqlite vendor/bin/phpunit
 */
class ProductBundleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Never on a real database.
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            $this->fail('This test must run on in-memory SQLite.');
        }

        Storage::fake(ProductAsset::DISK);

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('kind')->default('pattern');
            $table->unsignedBigInteger('shop_id')->default(1);
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_free')->default(false);
            $table->boolean('is_bundle')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('product_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id');
            $table->string('kind');
            $table->string('original_name');
            $table->string('path');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('mime')->nullable();
            $table->timestamp('file_created_at')->nullable();
            $table->timestamp('file_modified_at')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->nullableMorphs('mediable');
            $table->string('role')->nullable();
            $table->string('type')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_22_000100_create_product_bundle_items_table.php'))->up();

        $admin = (new User)->forceFill(['id' => 1, 'name' => 'Test', 'email' => 'test@example.com', 'is_admin' => true]);
        $this->actingAs($admin);
    }

    public function test_bundle_shows_its_products_with_their_files_in_the_chosen_order(): void
    {
        [$bundle, $a, $b] = [$this->product('Bundle', true), $this->product('Rosie Pouch Sewing Pattern PDF, Beginner'), $this->product('Tote')];
        $this->asset($a, 'pdf');
        $this->asset($a, 'source');
        $own = $this->asset($bundle, 'pdf');

        $this->attach($bundle, [$b->id, $a->id])->assertOk();

        $this->getJson("/manager/api/products/{$bundle->id}/assets")->assertOk()
            ->assertJsonCount(1, 'data.pdf')
            ->assertJsonPath('data.pdf.0.id', $own->id)
            ->assertJsonPath('bundle_items.0.id', $b->id)
            ->assertJsonPath('bundle_items.1.id', $a->id)
            ->assertJsonPath('bundle_items.1.price', 5.5)
            ->assertJsonCount(1, 'bundle_items.1.pdf')
            ->assertJsonCount(1, 'bundle_items.1.source');
    }

    public function test_product_file_downloads_from_its_own_url_but_is_not_deleted_through_the_bundle(): void
    {
        [$bundle, $a] = [$this->product('Bundle', true), $this->product('Tote')];
        $asset = $this->asset($a, 'pdf');
        $own = $this->asset($bundle, 'pdf');
        $this->attach($bundle, [$a->id])->assertOk();

        $url = $this->getJson("/manager/api/products/{$bundle->id}/assets")->json('bundle_items.0.pdf.0.download_url');
        $this->get($url)->assertOk();

        $this->deleteJson("/manager/api/products/{$bundle->id}/assets/{$asset->id}")->assertNotFound();
        Storage::disk(ProductAsset::DISK)->assertExists($asset->path);

        $this->deleteJson("/manager/api/products/{$bundle->id}/assets/{$own->id}")->assertOk();
        Storage::disk(ProductAsset::DISK)->assertMissing($own->path);
    }

    public function test_bundle_rejects_itself_and_other_bundles_and_can_be_emptied(): void
    {
        [$bundle, $other, $a] = [$this->product('Bundle', true), $this->product('Other', true), $this->product('Tote')];

        $this->attach($bundle, [$bundle->id])->assertUnprocessable();
        $this->attach($bundle, [$other->id])->assertUnprocessable();
        $this->assertDatabaseCount('product_bundle_items', 0);

        $this->attach($bundle, [$a->id])->assertOk();
        $this->attach($bundle, [])->assertOk();
        $this->assertDatabaseCount('product_bundle_items', 0);
    }

    public function test_attaching_products_marks_the_product_as_a_bundle(): void
    {
        [$plain, $a] = [$this->product('Not saved as bundle yet'), $this->product('Tote')];

        $this->attach($plain, [$a->id])->assertOk();

        $this->assertTrue($plain->fresh()->is_bundle);
    }

    public function test_bundle_is_missing_sources_until_every_product_has_them(): void
    {
        [$bundle, $a, $b] = [$this->product('Bundle', true), $this->product('A'), $this->product('B')];
        $missing = fn (string $kind = 'source') => Product::query()->missingAssets($kind)->orderBy('id')->pluck('id')->all();

        $this->assertSame([$bundle->id, $a->id, $b->id], $missing(), 'empty bundle');

        $this->attach($bundle, [$a->id, $b->id])->assertOk();
        $this->asset($a, 'source');
        $this->assertSame([$bundle->id, $b->id], $missing(), 'one of two');

        $this->asset($b, 'source');
        $this->assertSame([], $missing(), 'all of them');
        $this->assertSame([$bundle->id, $a->id, $b->id], $missing('pdf'), 'other kind is separate');

        $this->asset($bundle, 'pdf');
        $this->assertSame([$a->id, $b->id], $missing('pdf'), 'own file of the bundle');
    }

    public function test_bundle_takes_products_of_its_own_shop_only(): void
    {
        [$bundle, $same, $other] = [$this->product('Bundle', true)->fresh(), $this->product('Same shop'), $this->product('Other shop')];
        $other->forceFill(['shop_id' => 2])->saveQuietly();

        $this->attach($bundle, [$same->id, $other->id])->assertUnprocessable();
        $this->assertDatabaseCount('product_bundle_items', 0);
        $this->attach($bundle, [$same->id])->assertOk();
        $this->getJson("/manager/api/products/{$bundle->id}/assets")->assertJsonPath('shop_id', 1);
    }

    private function attach(Product $bundle, array $ids)
    {
        return $this->putJson("/manager/api/products/{$bundle->id}/bundle-items", ['product_ids' => $ids]);
    }

    private function product(string $name, bool $bundle = false): Product
    {
        $product = (new Product)->forceFill(['name' => $name, 'kind' => 'pattern', 'price' => 5.5, 'is_bundle' => $bundle]);
        $product->saveQuietly();

        return $product;
    }

    private function asset(Product $product, string $kind): ProductAsset
    {
        $path = "{$product->id}/{$kind}/".uniqid().'.bin';
        Storage::disk(ProductAsset::DISK)->put($path, 'x');

        return ProductAsset::create(['product_id' => $product->id, 'kind' => $kind, 'original_name' => "file.{$kind}", 'path' => $path, 'size_bytes' => 1]);
    }
}
