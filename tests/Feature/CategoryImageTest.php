<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CategoryImageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['role' => 'buyer']);
        $admin->is_admin = true;
        $admin->save();

        return $admin;
    }

    public function test_admin_can_add_change_and_remove_a_category_image(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Cinnamon balm',
            'image' => UploadedFile::fake()->image('balm.jpg', 300, 300),
        ])->assertSessionHasNoErrors();

        $category = Category::where('slug', 'cinnamon-balm')->firstOrFail();
        $this->assertNotNull($category->image_path);
        Storage::disk('public')->assertExists($category->image_path);
        $first = $category->image_path;

        $this->actingAs($admin)->post(route('admin.categories.image', $category), [
            'image' => UploadedFile::fake()->image('new.jpg', 300, 300),
        ])->assertSessionHasNoErrors();

        $category = $category->fresh();
        $this->assertNotSame($first, $category->image_path);
        Storage::disk('public')->assertMissing($first);

        $this->actingAs($admin)->delete(route('admin.categories.image.remove', $category))->assertSessionHasNoErrors();
        $this->assertNull($category->fresh()->image_path);
    }

    public function test_only_pictures_are_accepted(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'Plain', 'slug' => 'plain']);

        $this->actingAs($this->admin())->post(route('admin.categories.image', $category), [
            'image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('image');
    }

    public function test_home_page_shows_the_visible_categories_as_tiles(): void
    {
        Category::create(['name' => 'Shown', 'slug' => 'shown']);
        $hidden = Category::create(['name' => 'Hidden', 'slug' => 'hidden']);
        $hidden->forceFill(['is_active' => false])->save();

        $this->get('/')->assertInertia(fn (Assert $p) => $p
            ->has('categoryTiles', 1)
            ->where('categoryTiles.0.slug', 'shown'));
    }
}