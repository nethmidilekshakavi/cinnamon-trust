# Step 47: CMS - categories, site settings, admin dashboard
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








Save 'database\migrations\2026_12_08_100000_cms_categories_and_settings.php' @'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'sort_order']);
        });
    }
};
'@

Save 'app\Models\Setting.php' @'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Simple key / value settings that the admin can change in the CMS. */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'announcement' => '',
        'hero_subtitle' => 'The marketplace where Sri Lankan cinnamon brands meet buyers around the world.',
        'welcome_heading' => 'Real Ceylon cinnamon, with facts you can check',
        'about_intro' => 'Cinnamon Trust is an online marketplace where Sri Lankan cinnamon brands list their products and buyers around the world can discover, compare and order them with confidence.',
        'footer_about' => 'A marketplace where Sri Lankan cinnamon brands meet buyers around the world.',
        'contact_email' => 'cinnamontrust.lk@gmail.com',
        'phone_1' => '077 272 8738',
        'phone_2' => '070 772 8738',
        'address_1' => '31/3, Jayasinha Mawatha,',
        'address_2' => 'Beruwala, Sri Lanka',
        'facebook_url' => '',
        'instagram_url' => '',
    ];

    /** Saved values on top of the defaults. */
    public static function site(): array
    {
        return array_merge(self::DEFAULTS, static::query()->pluck('value', 'key')->map(fn ($v) => (string) $v)->all());
    }
}
'@

Save 'app\Http\Controllers\Admin\DashboardController.php' @'
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'pending' => Brand::where('status', 'pending')->count(),
                'approved' => Brand::where('status', 'approved')->count(),
                'declined' => Brand::where('status', 'declined')->count(),
                'products' => Product::count(),
                'published' => Product::where('is_published', true)->count(),
                'orders' => Order::count(),
                'users' => User::where('is_admin', false)->count(),
                'categories' => Category::count(),
            ],
            'waiting' => Brand::with('user:id,name')
                ->where('status', 'pending')
                ->orderBy('id')
                ->limit(5)
                ->get(['id', 'user_id', 'name', 'district', 'created_at']),
        ]);
    }
}
'@

Save 'app\Http\Controllers\Admin\CategoryController.php' @'
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        ]);

        $category = new Category();
        $category->forceFill([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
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

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->withErrors(['category' => 'This category has products. Hide it instead of deleting it.']);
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

Save 'app\Http\Controllers\Admin\SettingController.php' @'
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/Settings/Edit', ['settings' => Setting::site()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'announcement' => ['nullable', 'string', 'max:200'],
            'hero_subtitle' => ['required', 'string', 'max:200'],
            'welcome_heading' => ['required', 'string', 'max:120'],
            'about_intro' => ['required', 'string', 'max:500'],
            'footer_about' => ['required', 'string', 'max:200'],
            'contact_email' => ['required', 'email', 'max:120'],
            'phone_1' => ['required', 'string', 'max:30'],
            'phone_2' => ['nullable', 'string', 'max:30'],
            'address_1' => ['required', 'string', 'max:120'],
            'address_2' => ['nullable', 'string', 'max:120'],
            'facebook_url' => ['nullable', 'url', 'max:200'],
            'instagram_url' => ['nullable', 'url', 'max:200'],
        ]);

        foreach (array_keys(Setting::DEFAULTS) as $key) {
            if (array_key_exists($key, $data)) {
                Setting::updateOrCreate(['key' => $key], ['value' => (string) ($data[$key] ?? '')]);
            }
        }

        return back();
    }
}
'@

Save 'resources\js\Layouts\AdminLayout.vue' @'
<script setup>
import { Link, usePage } from '@inertiajs/vue3';

const user = usePage().props.auth.user;

const nav = [
    { label: 'Dashboard', href: () => route('admin.dashboard'), match: 'admin.dashboard' },
    { label: 'Brands', href: () => route('admin.brands.index'), match: 'admin.brands.*' },
    { label: 'Categories', href: () => route('admin.categories.index'), match: 'admin.categories.*' },
    { label: 'Site settings', href: () => route('admin.settings.edit'), match: 'admin.settings.*' },
];

const active = (m) => route().current(m);
</script>

<template>
    <div class="min-h-screen bg-[#FFF8E7] text-[#14241B]">
        <header class="bg-[#14503A] text-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4">
                <Link :href="route('admin.dashboard')" class="flex items-center gap-3">
                    <img src="/images/welcome/logo2.png" alt="" class="h-9 w-9 rounded-full bg-white object-contain" onerror="this.style.display='none'" />
                    <span>
                        <span class="block text-lg font-extrabold leading-tight">Cinnamon Trust</span>
                        <span class="block text-xs font-semibold text-[#E3B04B]">Owner / Admin</span>
                    </span>
                </Link>
                <div class="flex items-center gap-3 text-sm">
                    <Link :href="route('market.index')" class="hidden hover:text-[#E3B04B] sm:block">View website</Link>
                    <span class="hidden text-white/70 sm:block">{{ user.name }}</span>
                    <Link :href="route('logout')" method="post" as="button" class="rounded-full border border-white/40 px-4 py-1.5 font-semibold hover:bg-white/10">Log out</Link>
                </div>
            </div>
            <nav class="mx-auto flex max-w-6xl gap-1 overflow-x-auto px-4 pb-3 text-sm font-semibold">
                <Link v-for="n in nav" :key="n.label" :href="n.href()"
                    class="whitespace-nowrap rounded-full px-4 py-1.5 transition"
                    :class="active(n.match) ? 'bg-[#E3B04B] text-[#14241B]' : 'text-white/85 hover:bg-white/10'">{{ n.label }}</Link>
            </nav>
        </header>
        <main class="mx-auto max-w-6xl px-4 py-8">
            <slot />
        </main>
    </div>
</template>
'@

Save 'resources\js\Pages\Admin\Dashboard.vue' @'
<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ stats: Object, waiting: Array });

const cards = (s) => [
    { label: 'Waiting for approval', value: s.pending, href: route('admin.brands.index', { status: 'pending' }), hot: s.pending > 0 },
    { label: 'Approved brands', value: s.approved, href: route('admin.brands.index', { status: 'approved' }) },
    { label: 'Declined brands', value: s.declined, href: route('admin.brands.index', { status: 'declined' }) },
    { label: 'Products', value: s.products + ' (' + s.published + ' live)', href: null },
    { label: 'Orders', value: s.orders, href: null },
    { label: 'Users', value: s.users, href: null },
    { label: 'Categories', value: s.categories, href: route('admin.categories.index') },
];

const date = (d) => new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
</script>

<template>
    <Head title="Admin dashboard" />

    <AdminLayout>
        <h1 class="text-3xl font-extrabold">Dashboard</h1>
        <p class="mt-1 text-sm text-[#14241B]/60">A quick look at your marketplace.</p>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <component :is="c.href ? Link : 'div'" v-for="c in cards(stats)" :key="c.label" :href="c.href || undefined"
                class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-black/5 transition"
                :class="[c.href ? 'hover:ring-[#14503A]' : '', c.hot ? 'ring-2 ring-[#E3B04B]' : '']">
                <p class="text-sm font-semibold text-[#14241B]/60">{{ c.label }}</p>
                <p class="mt-2 text-3xl font-extrabold text-[#14503A]">{{ c.value }}</p>
            </component>
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-black/5 lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold">Waiting for approval</h2>
                    <Link :href="route('admin.brands.index')" class="text-sm font-semibold text-[#14503A] hover:underline">See all</Link>
                </div>
                <p v-if="!waiting.length" class="mt-4 text-sm text-[#14241B]/55">No brands are waiting. All done!</p>
                <ul v-else class="mt-4 divide-y divide-black/5">
                    <li v-for="b in waiting" :key="b.id" class="flex items-center gap-3 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold">{{ b.name }}</p>
                            <p class="truncate text-xs text-[#14241B]/55">{{ b.user?.name }} &middot; {{ b.district }} &middot; applied {{ date(b.created_at) }}</p>
                        </div>
                        <Link :href="route('admin.brands.show', b.id)" class="rounded-full bg-[#14503A] px-4 py-1.5 text-sm font-bold text-white hover:bg-[#0B3B2C]">Review</Link>
                    </li>
                </ul>
            </section>

            <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-black/5">
                <h2 class="text-lg font-extrabold">Manage the website</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    <li><Link :href="route('admin.categories.index')" class="font-semibold text-[#14503A] hover:underline">Categories</Link><span class="block text-[#14241B]/55">Add, rename, hide or reorder product categories.</span></li>
                    <li><Link :href="route('admin.settings.edit')" class="font-semibold text-[#14503A] hover:underline">Site settings</Link><span class="block text-[#14241B]/55">Contact details, home and about text, footer, announcement.</span></li>
                    <li><Link :href="route('admin.brands.index')" class="font-semibold text-[#14503A] hover:underline">Brand approvals</Link><span class="block text-[#14241B]/55">Approve or decline new sellers.</span></li>
                </ul>
            </section>
        </div>
    </AdminLayout>
</template>
'@

Save 'resources\js\Pages\Admin\Categories\Index.vue' @'
<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({ categories: Array });

const page = usePage();
const deleteError = computed(() => page.props.errors?.category);

const add = useForm({ name: '', sort_order: 0, is_active: true });
const addCategory = () => add.post(route('admin.categories.store'), { preserveScroll: true, onSuccess: () => add.reset() });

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
            <label class="flex items-center gap-2 pb-2 text-sm font-semibold">
                <input v-model="add.is_active" type="checkbox" class="rounded border-[#E8DFC9] text-[#14503A] focus:ring-[#14503A]" /> Show to buyers
            </label>
            <button type="submit" :disabled="add.processing || !add.name.trim()" class="rounded-full bg-[#14503A] px-7 py-2.5 text-sm font-bold text-white disabled:opacity-40">Add category</button>
        </form>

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
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold">{{ c.name }}</p>
                            <p class="text-xs text-[#14241B]/55">{{ c.products_count }} product{{ c.products_count === 1 ? '' : 's' }} &middot; order {{ c.sort_order }} &middot; /{{ c.slug }}</p>
                        </div>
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

Save 'resources\js\Pages\Admin\Settings\Edit.vue' @'
<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({ settings: Object });

const form = useForm({ ...props.settings });

const save = () => form.put(route('admin.settings.update'), { preserveScroll: true });

const input = 'mt-1 block w-full rounded-xl border border-[#E8DFC9] bg-white px-4 py-3 text-sm focus:border-[#14503A] focus:ring-[#14503A]';

const groups = [
    { title: 'Announcement banner', hint: 'Shown at the very top of the website. Leave empty to hide it.', fields: [
        ['announcement', 'Announcement', 'text', 'For example: Free shipping on orders over $50 this week!'],
    ] },
    { title: 'Home page', hint: 'Texts on the welcome page and the About page.', fields: [
        ['hero_subtitle', 'Home page text under the title', 'text'],
        ['welcome_heading', 'Home page heading (second section)', 'text'],
        ['about_intro', 'About page introduction', 'textarea'],
    ] },
    { title: 'Footer and contact', hint: 'Shown in the footer of every page.', fields: [
        ['footer_about', 'Footer description', 'text'],
        ['contact_email', 'Email', 'email'],
        ['phone_1', 'Phone 1', 'text'],
        ['phone_2', 'Phone 2 (optional)', 'text'],
        ['address_1', 'Address line 1', 'text'],
        ['address_2', 'Address line 2 (optional)', 'text'],
    ] },
    { title: 'Social media', hint: 'Optional. Links appear in the footer when filled.', fields: [
        ['facebook_url', 'Facebook page', 'url', 'https://facebook.com/...'],
        ['instagram_url', 'Instagram page', 'url', 'https://instagram.com/...'],
    ] },
];
</script>

<template>
    <Head title="Site settings" />

    <AdminLayout>
        <h1 class="text-3xl font-extrabold">Site settings</h1>
        <p class="mt-1 text-sm text-[#14241B]/60">Change the texts and contact details of the website without touching any code.</p>

        <form @submit.prevent="save" class="mt-6 space-y-6">
            <section v-for="g in groups" :key="g.title" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-black/5 sm:p-6">
                <h2 class="text-lg font-extrabold">{{ g.title }}</h2>
                <p class="text-sm text-[#14241B]/55">{{ g.hint }}</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div v-for="[key, label, type, ph] in g.fields" :key="key" :class="type === 'textarea' || key === 'announcement' || key === 'footer_about' || key === 'hero_subtitle' ? 'sm:col-span-2' : ''">
                        <label :for="key" class="text-sm font-semibold">{{ label }}</label>
                        <textarea v-if="type === 'textarea'" :id="key" v-model="form[key]" rows="3" :class="input"></textarea>
                        <input v-else :id="key" v-model="form[key]" :type="type" :placeholder="ph || ''" :class="input" />
                        <p v-if="form.errors[key]" class="mt-1 text-sm text-red-600">{{ form.errors[key] }}</p>
                    </div>
                </div>
            </section>

            <div class="flex items-center gap-4">
                <button type="submit" :disabled="form.processing" class="rounded-full bg-[#E3B04B] px-8 py-3 text-sm font-bold text-[#14241B] shadow hover:bg-[#f0c260] disabled:opacity-60">
                    {{ form.processing ? 'Saving...' : 'Save settings' }}
                </button>
                <span v-if="form.recentlySuccessful" class="text-sm font-semibold text-green-700">Saved. The website is updated.</span>
            </div>
        </form>
    </AdminLayout>
</template>
'@

Save 'resources\js\Components\SiteFooter.vue' @'
<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const year = new Date().getFullYear();

const site = computed(() => ({
    footer_about: 'A marketplace where Sri Lankan cinnamon brands meet buyers around the world.',
    contact_email: 'cinnamontrust.lk@gmail.com',
    phone_1: '077 272 8738',
    phone_2: '070 772 8738',
    address_1: '31/3, Jayasinha Mawatha,',
    address_2: 'Beruwala, Sri Lanka',
    facebook_url: '',
    instagram_url: '',
    ...(page.props.site ?? {}),
}));

const categories = computed(() => {
    const list = page.props.siteCategories;
    return Array.isArray(list) && list.length ? list : ['Cinnamon sticks', 'Cinnamon powder', 'Cinnamon tea', 'Cinnamon oil'];
});

const tel = (p) => 'tel:' + String(p).replace(/[^\d+]/g, '');
</script>

<template>
    <footer class="bg-[#082A20] text-white">
        <div class="mx-auto max-w-6xl px-4 py-12">
            <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                <div class="lg:col-span-1">
                    <div class="flex items-center gap-3">
                        <span class="grid h-14 w-14 place-items-center overflow-hidden rounded-full bg-white ring-2 ring-[#E3B04B]/70">
                            <img src="/images/welcome/logo2.png" alt="" class="h-full w-full object-cover mix-blend-multiply" />
                        </span>
                        <span class="text-xl font-extrabold">Cinnamon Trust</span>
                    </div>
                    <p class="mt-4 text-sm leading-relaxed text-white/70">{{ site.footer_about }}</p>

                    <div v-if="site.facebook_url || site.instagram_url" class="mt-4 flex gap-4 text-sm font-semibold">
                        <a v-if="site.facebook_url" :href="site.facebook_url" target="_blank" rel="noopener" class="text-[#E3B04B] hover:underline">Facebook</a>
                        <a v-if="site.instagram_url" :href="site.instagram_url" target="_blank" rel="noopener" class="text-[#E3B04B] hover:underline">Instagram</a>
                    </div>
                </div>

                <div>
                    <h4 class="text-sm font-bold uppercase tracking-wider text-[#E3B04B]">Explore</h4>
                    <ul class="mt-4 space-y-2 text-sm text-white/75">
                        <li><Link :href="route('market.index')" class="hover:text-[#E3B04B]">Marketplace</Link></li>
                        <li><Link :href="route('about')" class="hover:text-[#E3B04B]">About us</Link></li>
                        <li><Link :href="route('seller.create')" class="hover:text-[#E3B04B]">Sell on Cinnamon Trust</Link></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-sm font-bold uppercase tracking-wider text-[#E3B04B]">What you can buy</h4>
                    <ul class="mt-4 space-y-2 text-sm text-white/75">
                        <li v-for="c in categories" :key="c">{{ c }}</li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-sm font-bold uppercase tracking-wider text-[#E3B04B]">Contact</h4>
                    <ul class="mt-4 space-y-2 text-sm text-white/75">
                        <li><a :href="'mailto:' + site.contact_email" class="hover:text-[#E3B04B]">{{ site.contact_email }}</a></li>
                        <li v-if="site.address_1">{{ site.address_1 }}</li>
                        <li v-if="site.address_2">{{ site.address_2 }}</li>
                        <li v-if="site.phone_1"><a :href="tel(site.phone_1)" class="hover:text-[#E3B04B]">{{ site.phone_1 }}</a></li>
                        <li v-if="site.phone_2"><a :href="tel(site.phone_2)" class="hover:text-[#E3B04B]">{{ site.phone_2 }}</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 flex flex-col gap-2 border-t border-white/10 pt-6 text-xs text-white/55 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ year }} Cinnamon Trust. A final-year student project, Canterbury Christ Church University (Saegis Campus).</p>
                <p>Prototype: sample data, payments in test mode.</p>
            </div>
        </div>
    </footer>
</template>
'@

Save 'tests\Feature\CmsTest.php' @'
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
'@

Patch 'app\Models\Category.php' 'protected $fillable = [''name'', ''slug''];' @'
protected $fillable = ['name', 'slug'];

    protected $casts = ['is_active' => 'boolean'];
'@.TrimEnd() 'is_active'

Patch 'app\Http\Controllers\ProductController.php' 'Category::orderBy(''id'')->get([''id'', ''name'']),' @'
Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['id', 'name']),
'@.TrimEnd() 'where(''is_active'''

Patch 'app\Http\Controllers\MarketController.php' 'Category::orderBy(''id'')->get([''id'', ''name'', ''slug'']),' @'
Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'slug']),
'@.TrimEnd() 'where(''is_active'''

Patch 'app\Http\Middleware\HandleInertiaRequests.php' '''lkrRate'' => (float) config(''services.payhere.lkr_rate'', 300),' @'
'site' => fn () => \App\Models\Setting::site(),
            'siteCategories' => fn () => \App\Models\Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->pluck('name'),
            'lkrRate' => (float) config('services.payhere.lkr_rate', 300),
'@.TrimEnd() '''siteCategories'''

Patch 'routes\web.php' '->name(''brands.message'');' @'
->name('brands.message');
    Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/categories', [\App\Http\Controllers\Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [\App\Http\Controllers\Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [\App\Http\Controllers\Admin\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [\App\Http\Controllers\Admin\CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::get('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');
'@.TrimEnd() 'admin.dashboard'

Patch 'routes\web.php' 'return redirect()->route(''admin.brands.index'');' @'
return redirect()->route('admin.dashboard');
'@.TrimEnd() 'route(''admin.dashboard'')'

Patch 'tests\Feature\BrandApprovalTest.php' 'get(''/dashboard'')->assertRedirect(route(''admin.brands.index''))' @'
get('/dashboard')->assertRedirect(route('admin.dashboard'))
'@.TrimEnd() 'route(''admin.dashboard'')'

Patch 'resources\js\Layouts\MarketLayout.vue' '<header class="bg-[#0B3B2C] text-white">' @'
<div v-if="$page.props.site?.announcement" class="bg-[#E3B04B] px-4 py-2 text-center text-sm font-bold text-[#14241B]">{{ $page.props.site.announcement }}</div>
        <header class="bg-[#0B3B2C] text-white">
'@.TrimEnd() 'site?.announcement'

Patch 'resources\js\Pages\Welcome.vue' 'The marketplace where Sri Lankan cinnamon brands meet buyers around the world.' @'
{{ $page.props.site?.hero_subtitle || 'The marketplace where Sri Lankan cinnamon brands meet buyers around the world.' }}
'@.TrimEnd() 'site?.hero_subtitle'

Patch 'resources\js\Pages\Welcome.vue' 'Real Ceylon cinnamon, with facts you can check' @'
{{ $page.props.site?.welcome_heading || 'Real Ceylon cinnamon, with facts you can check' }}
'@.TrimEnd() 'site?.welcome_heading'

Patch 'resources\js\Pages\About.vue' 'Cinnamon Trust is an online marketplace where Sri Lankan cinnamon brands list their products and buyers around the world can discover, compare and order them with confidence.' @'
{{ $page.props.site?.about_intro || 'Cinnamon Trust is an online marketplace where Sri Lankan cinnamon brands list their products and buyers around the world can discover, compare and order them with confidence.' }}
'@.TrimEnd() 'site?.about_intro'

Write-Host "Updating database (adds category fields + settings table, keeps your data)..." -ForegroundColor Cyan
php artisan migrate --force
Write-Host "Building frontend..." -ForegroundColor Cyan
npm run build
Write-Host "Running tests..." -ForegroundColor Cyan
php artisan test
Write-Host "DONE. Log in as admin (admin@cinnamontrust.lk / admin123). You will see the new Dashboard, Categories and Site settings tabs." -ForegroundColor Green
