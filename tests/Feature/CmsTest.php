<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CmsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['role' => 'buyer']);
        $admin->is_admin = true;
        $admin->save();

        return $admin;
    }

    public function test_only_the_admin_can_open_the_cms_pages(): void
    {
        $this->get(route('admin.categories.index'))->assertRedirect(route('login'));

        $buyer = User::factory()->create(['role' => 'buyer']);
        foreach (['admin.dashboard', 'admin.categories.index', 'admin.settings.edit'] as $name) {
            $this->actingAs($buyer)->get(route($name))->assertForbidden();
        }
    }

    public function test_dashboard_shows_the_numbers(): void
    {
        $this->actingAs($this->admin())->get(route('admin.dashboard'))
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Dashboard')->has('stats.pending')->has('stats.categories')->has('waiting'));
    }

    public function test_admin_logs_in_to_the_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_add_rename_hide_and_delete_a_category(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Cinnamon soap', 'sort_order' => 3, 'is_active' => 1])
            ->assertSessionHasNoErrors();

        $category = Category::where('slug', 'cinnamon-soap')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Cinnamon soap'])->assertSessionHasErrors('name');

        $this->actingAs($admin)->put(route('admin.categories.update', $category), ['name' => 'Cinnamon soaps', 'sort_order' => 5, 'is_active' => 0])
            ->assertSessionHasNoErrors();

        $category = $category->fresh();
        $this->assertSame('Cinnamon soaps', $category->name);
        $this->assertSame('cinnamon-soap', $category->slug);
        $this->assertFalse((bool) $category->is_active);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_hidden_categories_are_not_offered_to_buyers_and_a_used_category_cannot_be_deleted(): void
    {
        $admin = $this->admin();

        $shown = Category::create(['name' => 'Shown cat', 'slug' => 'shown-cat']);
        $hidden = Category::create(['name' => 'Hidden cat', 'slug' => 'hidden-cat']);
        $hidden->forceFill(['is_active' => false])->save();

        $this->get(route('market.index'))->assertInertia(fn (Assert $p) => $p
            ->has('options.categories', 1)
            ->where('options.categories.0.slug', 'shown-cat'));

        $owner = User::factory()->create(['role' => 'buyer']);
        $brand = Brand::create(['user_id' => $owner->id, 'name' => 'Cat Brand', 'district' => 'Galle']);
        $brand->products()->create([
            'category_id' => $shown->id, 'name' => 'Cat product', 'quality_level' => 'high', 'grade' => null,
            'ingredients' => 'x', 'net_quantity' => 100, 'unit' => 'g', 'price' => 5, 'stock' => 5,
            'is_organic' => false, 'growing_method' => 'compost', 'batch_code' => 'CAT-1',
            'production_date' => now()->subMonth()->toDateString(), 'expiry_date' => now()->addYear()->toDateString(),
            'is_published' => true, 'description' => 'x',
        ]);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $shown))->assertSessionHasErrors('category');
        $this->assertDatabaseHas('categories', ['id' => $shown->id]);
    }

    public function test_settings_are_saved_and_shared_with_every_page(): void
    {
        $admin = $this->admin();

        $this->get(route('about'))->assertInertia(fn (Assert $p) => $p->where('site.phone_1', '077 272 8738'));

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'announcement' => 'Sale this week',
            'hero_subtitle' => 'New hero text',
            'welcome_heading' => 'New heading',
            'about_intro' => 'New about text',
            'footer_about' => 'New footer text',
            'contact_email' => 'hello@example.com',
            'phone_1' => '011 111 1111',
            'phone_2' => '',
            'address_1' => '1 Main Road',
            'address_2' => 'Colombo',
            'facebook_url' => 'https://facebook.com/ct',
            'instagram_url' => '',
        ])->assertSessionHasNoErrors();

        $this->get(route('about'))->assertInertia(fn (Assert $p) => $p
            ->where('site.phone_1', '011 111 1111')
            ->where('site.announcement', 'Sale this week')
            ->where('site.phone_2', ''));

        $this->actingAs($admin)->put(route('admin.settings.update'), ['contact_email' => 'bad'])->assertSessionHasErrors(['contact_email', 'phone_1']);
    }
}