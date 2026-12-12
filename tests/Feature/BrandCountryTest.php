<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandCountryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_sri_lankan_brands_can_register(): void
    {
        $user = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($user)->post(route('seller.brand.store'), [
            'name' => 'Foreign Spice', 'district' => 'Galle', 'country' => 'India',
        ])->assertSessionHasErrors('country');

        $this->assertNull($user->fresh()->brand);

        $this->actingAs($user)->post(route('seller.brand.store'), [
            'name' => 'Local Spice', 'district' => 'Galle', 'country' => 'Sri Lanka',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Sri Lanka', $user->fresh()->brand->country);
    }
}