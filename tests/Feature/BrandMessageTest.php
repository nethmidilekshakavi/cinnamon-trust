<?php

namespace Tests\Feature;

use App\Mail\BrandMessageMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BrandMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_seller_can_message_each_other_about_an_application(): void
    {
        Mail::fake();
        config(['mail.from.address' => 'shop@example.com']);

        $admin = User::factory()->create(['role' => 'buyer']);
        $admin->is_admin = true;
        $admin->save();

        $seller = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($seller)->post(route('seller.brand.store'), ['name' => 'Chat Spice', 'district' => 'Galle']);
        $brand = $seller->fresh()->brand;

        $this->actingAs($admin)->post(route('admin.brands.message', $brand), ['body' => 'Please add your registration number.'])->assertSessionHasNoErrors();
        Mail::assertSent(BrandMessageMail::class, fn ($m) => $m->hasTo($seller->email) && $m->toSeller);

        $this->actingAs($seller->fresh())->get(route('seller.dashboard'))
            ->assertInertia(fn (Assert $p) => $p->component('Seller/Pending')->has('messages', 1)->where('messages.0.from_admin', true));

        $this->actingAs($seller->fresh())->post(route('seller.brand.message'), ['body' => 'Added, thank you.'])->assertSessionHasNoErrors();
        Mail::assertSent(BrandMessageMail::class, fn ($m) => $m->hasTo('shop@example.com') && ! $m->toSeller);

        $this->actingAs($admin)->get(route('admin.brands.show', $brand))
            ->assertInertia(fn (Assert $p) => $p->has('brand.messages', 2));
    }

    public function test_only_admin_can_use_the_admin_message_route_and_text_is_required(): void
    {
        $seller = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($seller)->post(route('seller.brand.store'), ['name' => 'Chat Two', 'district' => 'Galle']);
        $brand = $seller->fresh()->brand;

        $this->actingAs($seller->fresh())->post(route('admin.brands.message', $brand), ['body' => 'hello'])->assertForbidden();
        $this->actingAs($seller->fresh())->post(route('seller.brand.message'), ['body' => ''])->assertSessionHasErrors('body');
    }
}