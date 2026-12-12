<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PassportTest extends TestCase
{
    use RefreshDatabase;

    private function product(?string $batchCode): Product
    {
        $owner = User::factory()->create(['role' => 'buyer']);
        $brand = Brand::create(['user_id' => $owner->id, 'name' => 'Passport Brand', 'district' => 'Galle']);
        $category = Category::create(['name' => 'Passport cat', 'slug' => 'passport-cat']);

        return $brand->products()->create([
            'category_id' => $category->id, 'name' => 'Passport product', 'quality_level' => 'high', 'grade' => null,
            'ingredients' => 'Ceylon cinnamon', 'net_quantity' => 100, 'unit' => 'g', 'price' => 5, 'stock' => 5,
            'is_organic' => false, 'growing_method' => 'compost', 'batch_code' => $batchCode,
            'production_date' => now()->subMonth()->toDateString(), 'expiry_date' => now()->addYear()->toDateString(),
            'is_published' => true, 'description' => 'x',
        ]);
    }

    private function batch(): Batch
    {
        $grower = User::factory()->create(['role' => 'grower']);

        return Batch::create([
            'grower_id' => $grower->id, 'plot' => 'Plot A', 'weight_kg' => 40, 'harvest_date' => now()->subDays(20)->toDateString(),
            'drying_days' => 5, 'grade' => 'C5', 'source' => 'sms', 'status' => 'recorded',
        ])->fresh();
    }

    public function test_product_page_shows_the_passport_of_its_batch(): void
    {
        $batch = $this->batch();
        $product = $this->product(strtolower($batch->code));

        $this->assertSame($batch->code, $product->fresh()->batch_code);

        $this->get(route('market.show', $product->slug))->assertInertia(fn (Assert $p) => $p
            ->where('passport.code', $batch->code)
            ->where('passport.plot', 'Plot A')
            ->missing('passport.grower_id')
            ->missing('passport.notes'));
    }

    public function test_no_passport_when_the_batch_code_is_unknown_or_empty(): void
    {
        $unknown = $this->product('CIN-9999');
        $this->get(route('market.show', $unknown->slug))->assertInertia(fn (Assert $p) => $p->where('passport', null));
    }

    public function test_marketplace_cards_know_which_products_have_a_passport(): void
    {
        $batch = $this->batch();
        $this->product($batch->code);

        $this->get(route('market.index'))->assertInertia(fn (Assert $p) => $p
            ->where('products.data.0.passport.code', $batch->code));
    }
}