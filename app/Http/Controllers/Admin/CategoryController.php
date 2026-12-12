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
            'name_si' => ['nullable', 'string', 'max:150'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $category = new Category();
        $category->forceFill([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'name_si' => ($data['name_si'] ?? '') !== '' ? trim($data['name_si']) : null,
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
            'name_si' => ['nullable', 'string', 'max:150'],
        ]);

        // the slug stays the same, so links to the category keep working
        $category->forceFill([
            'name' => $data['name'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
            // the quick Visible/Hidden button does not send name_si, so keep the saved one then
            'name_si' => $request->has('name_si')
                ? (($data['name_si'] ?? '') !== '' ? trim($data['name_si']) : null)
                : $category->name_si,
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