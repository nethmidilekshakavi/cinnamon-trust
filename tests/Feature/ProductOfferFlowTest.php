<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductOfferFlowTest extends TestCase
{
    use RefreshDatabase;

    private function category(): Category
    {
        return Category::firstOrCreate(['slug' => 'cinnamon-sticks'], ['name' => 'Cinnamon sticks']);
    }

    private function seller(): array
    {
        $user = User::factory()->create();
        $brand = Brand::create(['user_id' => $user->id, 'name' => 'Ceylon Gold', 'district' => 'Galle']);

        return [$user, $brand];
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'category_id' => $this->category()->id,
            'name' => 'Alba Sticks 100g',
            'quality_level' => 'high',
            'grade' => 'Alba',
            'ingredients' => '100% Ceylon cinnamon',
            'net_quantity' => 100,
            'unit' => 'g',
            'price' => 10,
            'stock' => 20,
            'is_published' => 1,
        ], $override);
    }

    public function test_a_seller_can_add_a_product_with_an_offer(): void
    {
        [$user, $brand] = $this->seller();

        $this->actingAs($user)
            ->post('/seller/products', $this->payload(['discount_percent' => 20, 'offer_ends_at' => now()->addDays(5)->format('Y-m-d')]))
            ->assertSessionHasNoErrors();

        $product = $brand->products()->firstOrFail();
        $this->assertSame(20, (int) $product->discount_percent);
        $this->assertSame('8.00', $product->effective_price);
    }

    public function test_a_discount_above_ninety_percent_is_rejected(): void
    {
        [$user] = $this->seller();

        $this->actingAs($user)->post('/seller/products', $this->payload(['discount_percent' => 95]))
            ->assertSessionHasErrors('discount_percent');
    }

    public function test_an_end_date_needs_a_discount(): void
    {
        [$user] = $this->seller();

        $this->actingAs($user)->post('/seller/products', $this->payload(['offer_ends_at' => now()->addDays(2)->format('Y-m-d')]))
            ->assertSessionHasErrors('discount_percent');
    }

    public function test_an_end_date_in_the_past_is_rejected(): void
    {
        [$user] = $this->seller();

        $this->actingAs($user)->post('/seller/products', $this->payload(['discount_percent' => 10, 'offer_ends_at' => '2020-01-01']))
            ->assertSessionHasErrors('offer_ends_at');
    }

    public function test_checkout_charges_the_offer_price_and_the_order_keeps_it(): void
    {
        [, $brand] = $this->seller();
        $product = $brand->products()->create($this->payload(['discount_percent' => 20, 'stock' => 5]));
        $buyer = User::factory()->create();

        $this->actingAs($buyer)->post('/checkout/'.$product->slug, [
            'quantity' => 2,
            'shipping_name' => 'Emma Buyer',
            'shipping_address' => '12 High Street',
            'shipping_city' => 'London',
            'shipping_postal_code' => 'N1 1AA',
            'shipping_country' => 'United Kingdom',
            'accept_prototype' => 1,
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('8.00', (string) $order->unit_price);
        $this->assertSame('16.00', (string) $order->total);

        // the offer ending later does not change the order that was already placed
        $product->update(['discount_percent' => null]);
        $this->assertSame('16.00', (string) $order->fresh()->total);
    }

    public function test_the_marketplace_price_filter_uses_the_offer_price(): void
    {
        [, $brand] = $this->seller();
        $brand->forceFill(['status' => 'approved'])->save();
        $brand->products()->create($this->payload(['name' => 'On Offer', 'price' => 10, 'discount_percent' => 50]));
        $brand->products()->create($this->payload(['name' => 'Normal', 'price' => 10]));

        $this->get('/market?max_price=6')->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.name', 'On Offer')
            ->where('products.data.0.effective_price', '5.00'));
    }
}