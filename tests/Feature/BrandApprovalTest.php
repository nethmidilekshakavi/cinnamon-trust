<?php

namespace Tests\Feature;

use App\Mail\BrandApprovedMail;
use App\Mail\BrandDeclinedMail;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BrandApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['role' => 'buyer']);
        $admin->is_admin = true;
        $admin->save();

        return $admin;
    }

    private function applicant(): array
    {
        $user = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($user)->post(route('seller.brand.store'), ['name' => 'Wait Spice', 'district' => 'Galle'])
            ->assertRedirect(route('seller.dashboard'));

        return [$user->fresh(), $user->fresh()->brand];
    }

    public function test_new_brand_waits_for_approval_and_cannot_sell_yet(): void
    {
        [$user, $brand] = $this->applicant();

        $this->assertSame('pending', $brand->status);

        $this->actingAs($user)->get(route('seller.dashboard'))
            ->assertInertia(fn (Assert $p) => $p->component('Seller/Pending')->where('brand.status', 'pending'));

        $this->actingAs($user)->get(route('seller.products.index'))->assertRedirect(route('seller.dashboard'));
        $this->actingAs($user)->get(route('seller.card'))->assertRedirect(route('seller.dashboard'));
        $this->actingAs($user)->get(route('seller.brand.edit'))->assertOk();
        $this->get(route('market.brand', $brand->slug))->assertNotFound();
    }

    public function test_only_admin_can_open_the_approval_pages(): void
    {
        [, $brand] = $this->applicant();

        $this->app["auth"]->forgetGuards();
        $this->get(route('admin.brands.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'buyer']))
            ->get(route('admin.brands.index'))->assertForbidden();

        $this->actingAs($this->admin())->get(route('admin.brands.index'))
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Brands/Index')->where('counts.pending', 1));

        $this->actingAs($this->admin())->get(route('admin.brands.show', $brand))
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Brands/Show')->where('brand.name', 'Wait Spice'));
    }

    public function test_admin_goes_to_the_approval_list_after_login(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')->assertRedirect(route('admin.dashboard'));
    }

    public function test_approving_emails_the_seller_and_opens_the_seller_area(): void
    {
        Mail::fake();
        [$user, $brand] = $this->applicant();

        $this->actingAs($this->admin())->post(route('admin.brands.approve', $brand))->assertRedirect();

        $this->assertSame('approved', $brand->fresh()->status);
        Mail::assertSent(BrandApprovedMail::class, fn ($m) => $m->hasTo($user->email));

        $user = $user->fresh();
        $this->actingAs($user)->get(route('seller.dashboard'))->assertInertia(fn (Assert $p) => $p->component('Seller/Dashboard'));
        $this->actingAs($user)->get(route('seller.card'))
            ->assertInertia(fn (Assert $p) => $p->component('Seller/WelcomeCard')->where('brand.name', 'Wait Spice')->has('sellerId'));
        $this->get(route('market.brand', $brand->slug))->assertOk();
    }

    public function test_declining_needs_a_reason_and_the_seller_can_resubmit(): void
    {
        Mail::fake();
        [$user, $brand] = $this->applicant();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.brands.decline', $brand), ['reason' => ''])->assertSessionHasErrors('reason');

        $this->actingAs($admin)->post(route('admin.brands.decline', $brand), ['reason' => 'Please add a registration number.']);
        $this->assertSame('declined', $brand->fresh()->status);
        Mail::assertSent(BrandDeclinedMail::class, fn ($m) => $m->hasTo($user->email));

        $user = $user->fresh();
        $this->actingAs($user)->get(route('seller.dashboard'))
            ->assertInertia(fn (Assert $p) => $p->component('Seller/Pending')->where('brand.status', 'declined'));

        $this->actingAs($user)->put(route('seller.brand.update'), ['name' => 'Wait Spice', 'district' => 'Galle'])->assertSessionHasNoErrors();
        $this->assertSame('pending', $brand->fresh()->status);
    }

    public function test_make_admin_command_creates_a_login(): void
    {
        $this->artisan('app:make-admin', ['email' => 'owner@example.com', 'password' => 'admin123'])->assertSuccessful();

        $owner = User::where('email', 'owner@example.com')->first();
        $this->assertTrue((bool) $owner->is_admin);
        $this->assertNotNull($owner->email_verified_at);
    }
}