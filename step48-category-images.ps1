# Step 48: category images (admin upload) + category tiles on the home page
# ASCII only. Run from D:\IdeaProjects\cinnamon-passport

if (-not (Test-Path 'artisan')) { Write-Host "ERROR: run this in the project folder" -ForegroundColor Red; exit 1 }
$utf8 = New-Object System.Text.UTF8Encoding($false)
$root = (Get-Location).Path

function Save($path, $content) {
    $full = Join-Path $root $path
    $dir = Split-Path $full -Parent
    if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Path $dir -Force | Out-Null }
    $content = $content -replace "`r`n", "`n"
    [System.IO.File]::WriteAllText($full, $content, $utf8)
    Write-Host "wrote: $path"
}

function Patch($path, $find, $replace, $marker) {
    $full = Join-Path $root $path
    if (-not (Test-Path $full)) { Write-Warning "missing file: $path"; return }
    $t = [System.IO.File]::ReadAllText($full, $utf8)
    if ($t.Contains($marker)) { Write-Host "skipped (already done): $path"; return }
    if (-not $t.Contains($find)) { Write-Warning "COULD NOT PATCH $path - text not found: $find"; return }
    $i = $t.IndexOf($find)
    $t = $t.Substring(0, $i) + $replace + $t.Substring($i + $find.Length)
    [System.IO.File]::WriteAllText($full, $t, $utf8)
    Write-Host "patched: $path"
}








Save 'database\migrations\2026_12_08_110000_category_images.php' @'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('image_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};
'@

Save 'app\Http\Controllers\Admin\CategoryController.php' @'
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Categories/Index', [
            'categories' => Category::withCount('products')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:categories,name'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $category = new Category();
        $category->forceFill([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
            'image_path' => $request->hasFile('image') ? $request->file('image')->store('categories', 'public') : null,
        ])->save();

        return back();
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('categories', 'name')->ignore($category->id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // the slug stays the same, so links to the category keep working
        $category->forceFill([
            'name' => $data['name'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ])->save();

        return back();
    }

    public function image(Request $request, Category $category): RedirectResponse
    {
        $request->validate(['image' => ['required', 'image', 'max:4096']]);

        if ($category->image_path) {
            Storage::disk('public')->delete($category->image_path);
        }

        $category->forceFill(['image_path' => $request->file('image')->store('categories', 'public')])->save();

        return back();
    }

    public function removeImage(Category $category): RedirectResponse
    {
        if ($category->image_path) {
            Storage::disk('public')->delete($category->image_path);
        }

        $category->forceFill(['image_path' => null])->save();

        return back();
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->withErrors(['category' => 'This category has products. Hide it instead of deleting it.']);
        }

        if ($category->image_path) {
            Storage::disk('public')->delete($category->image_path);
        }

        $category->delete();

        return back();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;

        while (Category::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
'@

Save 'resources\js\Pages\Admin\Categories\Index.vue' @'
<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({ categories: Array });

const page = usePage();
const deleteError = computed(() => page.props.errors?.category);

const add = useForm({ name: '', sort_order: 0, is_active: true, image: null });
const addFile = ref(null);
const addCategory = () => add.post(route('admin.categories.store'), {
    preserveScroll: true,
    forceFormData: true,
    onSuccess: () => { add.reset(); if (addFile.value) addFile.value.value = ''; },
});

const imageError = computed(() => page.props.errors?.image);
const uploadImage = (c, e) => {
    const file = e.target.files[0];
    if (!file) return;
    router.post(route('admin.categories.image', c.id), { image: file }, { preserveScroll: true, forceFormData: true });
    e.target.value = '';
};
const removeImage = (c) => router.delete(route('admin.categories.image.remove', c.id), { preserveScroll: true });

const editing = ref(null);
const draft = reactive({ name: '', sort_order: 0, is_active: true });
const errors = ref({});

const startEdit = (c) => {
    editing.value = c.id;
    draft.name = c.name;
    draft.sort_order = c.sort_order;
    draft.is_active = !!c.is_active;
    errors.value = {};
};

const save = (c) => {
    router.put(route('admin.categories.update', c.id), { ...draft }, {
        preserveScroll: true,
        onError: (e) => { errors.value = e; },
        onSuccess: () => { editing.value = null; },
    });
};

const toggle = (c) => {
    router.put(route('admin.categories.update', c.id), { name: c.name, sort_order: c.sort_order, is_active: !c.is_active }, { preserveScroll: true });
};

const remove = (c) => {
    if (!confirm('Delete the category "' + c.name + '"?')) return;
    router.delete(route('admin.categories.destroy', c.id), { preserveScroll: true });
};

const input = 'rounded-xl border border-[#E8DFC9] px-3 py-2 text-sm focus:border-[#14503A] focus:ring-[#14503A]';
</script>

<template>
    <Head title="Categories" />

    <AdminLayout>
        <h1 class="text-3xl font-extrabold">Categories</h1>
        <p class="mt-1 text-sm text-[#14241B]/60">These appear in the marketplace filters, the product form and the website footer. Hidden categories are not shown to buyers or sellers.</p>

        <form @submit.prevent="addCategory" class="mt-6 flex flex-wrap items-end gap-3 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-black/5">
            <div class="min-w-[14rem] flex-1">
                <label class="text-sm font-semibold">New category</label>
                <input v-model="add.name" type="text" placeholder="For example: Cinnamon soap" :class="input" class="mt-1 block w-full" />
                <p v-if="add.errors.name" class="mt-1 text-sm text-red-600">{{ add.errors.name }}</p>
            </div>
            <div>
                <label class="text-sm font-semibold">Order</label>
                <input v-model="add.sort_order" type="number" min="0" max="999" :class="input" class="mt-1 block w-24" />
            </div>
            <div>
                <label class="text-sm font-semibold">Image (optional)</label>
                <input ref="addFile" type="file" accept="image/*" @input="add.image = $event.target.files[0]" class="mt-1 block w-56 text-sm" />
                <p v-if="add.errors.image" class="mt-1 text-sm text-red-600">{{ add.errors.image }}</p>
            </div>
            <label class="flex items-center gap-2 pb-2 text-sm font-semibold">
                <input v-model="add.is_active" type="checkbox" class="rounded border-[#E8DFC9] text-[#14503A] focus:ring-[#14503A]" /> Show to buyers
            </label>
            <button type="submit" :disabled="add.processing || !add.name.trim()" class="rounded-full bg-[#14503A] px-7 py-2.5 text-sm font-bold text-white disabled:opacity-40">Add category</button>
        </form>

        <p v-if="imageError" class="mt-4 rounded-xl bg-red-50 px-4 py-2 text-sm font-medium text-red-700">{{ imageError }}</p>
        <p v-if="deleteError" class="mt-4 rounded-xl bg-red-50 px-4 py-2 text-sm font-medium text-red-700">{{ deleteError }}</p>

        <div class="mt-6 overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-black/5">
            <p v-if="!categories.length" class="p-10 text-center text-[#14241B]/55">No categories yet.</p>

            <ul v-else class="divide-y divide-black/5">
                <li v-for="c in categories" :key="c.id" class="flex flex-wrap items-center gap-3 p-4 sm:px-6">
                    <template v-if="editing === c.id">
                        <div class="min-w-[12rem] flex-1">
                            <input v-model="draft.name" type="text" :class="input" class="block w-full" />
                            <p v-if="errors.name" class="mt-1 text-sm text-red-600">{{ errors.name }}</p>
                        </div>
                        <input v-model="draft.sort_order" type="number" min="0" max="999" :class="input" class="w-24" />
                        <label class="flex items-center gap-2 text-sm font-semibold">
                            <input v-model="draft.is_active" type="checkbox" class="rounded border-[#E8DFC9] text-[#14503A] focus:ring-[#14503A]" /> Show
                        </label>
                        <button type="button" @click="save(c)" class="rounded-full bg-[#14503A] px-5 py-1.5 text-sm font-bold text-white">Save</button>
                        <button type="button" @click="editing = null" class="rounded-full border border-black/20 px-5 py-1.5 text-sm font-semibold">Cancel</button>
                    </template>

                    <template v-else>
                        <div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-[#14503A]/10">
                            <img v-if="c.image_url" :src="c.image_url" :alt="c.name" class="h-full w-full object-cover" />
                            <span v-else class="grid h-full w-full place-items-center text-xs text-[#14241B]/40">No image</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold">{{ c.name }}</p>
                            <p class="text-xs text-[#14241B]/55">{{ c.products_count }} product{{ c.products_count === 1 ? '' : 's' }} &middot; order {{ c.sort_order }} &middot; /{{ c.slug }}</p>
                        </div>
                        <label class="cursor-pointer rounded-full border border-black/20 px-3 py-1 text-xs font-semibold hover:bg-black/5">
                            {{ c.image_url ? 'Change image' : 'Add image' }}
                            <input type="file" accept="image/*" class="hidden" @change="uploadImage(c, $event)" />
                        </label>
                        <button v-if="c.image_url" type="button" @click="removeImage(c)" class="text-xs font-semibold text-red-600 hover:underline">Remove image</button>
                        <button type="button" @click="toggle(c)" class="rounded-full px-3 py-1 text-xs font-bold"
                            :class="c.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600'">{{ c.is_active ? 'Visible' : 'Hidden' }}</button>
                        <button type="button" @click="startEdit(c)" class="rounded-full border border-[#14503A] px-4 py-1.5 text-sm font-semibold text-[#14503A] hover:bg-[#14503A]/5">Edit</button>
                        <button type="button" @click="remove(c)" class="rounded-full border border-red-500 px-4 py-1.5 text-sm font-semibold text-red-600 hover:bg-red-50">Delete</button>
                    </template>
                </li>
            </ul>
        </div>
    </AdminLayout>
</template>
'@

Save 'tests\Feature\CategoryImageTest.php' @'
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
'@

Patch 'app\Models\Category.php' 'protected $casts = [''is_active'' => ''boolean''];' @'
protected $casts = ['is_active' => 'boolean'];

    protected $appends = ['image_url'];

    protected function imageUrl(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::get(fn () => $this->image_path ? '/storage/'.$this->image_path : null);
    }
'@.TrimEnd() 'imageUrl'

Patch 'app\Http\Middleware\HandleInertiaRequests.php' '''siteCategories'' =>' @'
'categoryTiles' => fn () => \App\Models\Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'slug', 'image_path'])->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug, 'image_url' => $c->image_url])->values(),
            'siteCategories' =>
'@.TrimEnd() '''categoryTiles'''

Patch 'routes\web.php' '->name(''categories.destroy'');' @'
->name('categories.destroy');
    Route::post('/categories/{category}/image', [\App\Http\Controllers\Admin\CategoryController::class, 'image'])->name('categories.image');
    Route::delete('/categories/{category}/image', [\App\Http\Controllers\Admin\CategoryController::class, 'removeImage'])->name('categories.image.remove');
'@.TrimEnd() 'categories.image'

Patch 'resources\js\Pages\Welcome.vue' '<SiteFooter />' @'
<section v-if="$page.props.categoryTiles?.length" class="bg-[#FFF9EC] py-14">
            <div class="mx-auto max-w-6xl px-4">
                <p class="text-sm font-semibold uppercase tracking-wider text-[#B5832F]">What you can buy</p>
                <h3 class="mt-2 text-2xl font-extrabold sm:text-3xl">Shop by category</h3>
                <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    <Link v-for="c in $page.props.categoryTiles" :key="c.slug" :href="route('market.index', { category: c.slug })"
                        class="group overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-black/5 transition hover:-translate-y-1 hover:shadow-lg">
                        <div class="aspect-[4/3] w-full overflow-hidden bg-gradient-to-br from-[#14503A] to-[#8A5427]">
                            <img v-if="c.image_url" :src="c.image_url" :alt="c.name" class="h-full w-full object-cover transition group-hover:scale-105" />
                        </div>
                        <p class="px-4 py-3 font-bold">{{ c.name }}</p>
                    </Link>
                </div>
            </div>
        </section>

        <SiteFooter />
'@.TrimEnd() 'categoryTiles'

Write-Host "Linking storage (safe if already done)..." -ForegroundColor Cyan
php artisan storage:link 2>$null
Write-Host "Updating database..." -ForegroundColor Cyan
php artisan migrate --force
Write-Host "Building frontend..." -ForegroundColor Cyan
npm run build
Write-Host "Running tests..." -ForegroundColor Cyan
php artisan test
Write-Host "DONE. Admin > Categories: add images. The home page now shows category tiles." -ForegroundColor Green
