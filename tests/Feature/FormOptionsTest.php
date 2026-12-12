<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\FormOption;
use App\Models\User;
use App\Support\BrandOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FormOptionsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['role' => 'buyer']);
        $admin->is_admin = true;
        $admin->save();

        return $admin;
    }

    public function test_the_starting_options_are_in_the_database(): void
    {
        $this->assertContains('Cinnamon powder', BrandOptions::all()['categories']);
        $this->assertContains('Halal', BrandOptions::all()['certifications']);
    }

    public function test_only_the_admin_can_open_form_options(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($buyer)->get(route('admin.options.index'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.options.index'))
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Options/Index')->has('groups', 6));
    }

    public function test_admin_adds_hides_and_translates_an_option(): void
    {
        $admin = $this->admin();
        $si = "\u{0D9A}\u{0DD4}\u{0DBB}\u{0DD4}\u{0DB3}\u{0DD4}";

        $this->actingAs($admin)->post(route('admin.options.store'), [
            'group' => 'categories', 'label' => 'Herbal tea blend', 'label_si' => $si, 'sort_order' => 5,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('admin.options.store'), ['group' => 'categories', 'label' => 'Herbal tea blend'])
            ->assertSessionHasErrors('label');
        $this->actingAs($admin)->post(route('admin.options.store'), ['group' => 'nonsense', 'label' => 'X'])
            ->assertSessionHasErrors('group');

        $this->assertContains('Herbal tea blend', BrandOptions::all()['categories']);
        $this->assertContains('Herbal tea blend', BrandOptions::values('categories'));

        $this->get(route('about'))->assertInertia(fn (Assert $p) => $p->where('i18nExtra.Herbal tea blend', $si));

        $option = FormOption::where('label', 'Herbal tea blend')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.options.update', $option), ['label' => 'Herbal tea blend', 'label_si' => $si, 'sort_order' => 5, 'is_active' => 0])
            ->assertSessionHasNoErrors();

        $this->assertNotContains('Herbal tea blend', BrandOptions::all()['categories']);
        $this->assertContains('Herbal tea blend', BrandOptions::values('categories'));
    }

    public function test_renaming_and_deleting_an_option_updates_the_brands_that_use_it(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create(['role' => 'buyer']);

        $brand = new Brand();
        $brand->forceFill([
            'user_id' => $owner->id, 'name' => 'Option Brand', 'district' => 'Galle',
            'category' => 'Cinnamon powder', 'certifications' => ['Organic', 'Halal'],
        ])->save();

        $halal = FormOption::where('group', 'certifications')->where('label', 'Halal')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.options.update', $halal), ['label' => 'Halal certified', 'is_active' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame(['Organic', 'Halal certified'], $brand->fresh()->certifications);

        $powder = FormOption::where('group', 'categories')->where('label', 'Cinnamon powder')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.options.update', $powder), ['label' => 'Cinnamon powders', 'is_active' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame('Cinnamon powders', $brand->fresh()->category);

        $organic = FormOption::where('group', 'certifications')->where('label', 'Organic')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.options.destroy', $organic))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('form_options', ['id' => $organic->id]);
        $this->assertSame(['Halal certified'], $brand->fresh()->certifications);
    }
}