<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\FormOption;
use App\Support\BrandOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FormOptionController extends Controller
{
    /** which brand column stores each group (and whether it holds a list) */
    private const COLUMNS = [
        'categories' => ['category', false],
        'brand_types' => ['brand_type', false],
        'business_types' => ['business_type', false],
        'target_markets' => ['target_markets', true],
        'shipping_methods' => ['shipping_methods', true],
        'certifications' => ['certifications', true],
    ];

    public function index(): Response
    {
        $options = FormOption::orderBy('sort_order')->orderBy('id')->get()->groupBy('group');

        $groups = [];
        foreach (BrandOptions::GROUPS as $key => $title) {
            $used = $this->usage($key);
            $list = ($options[$key] ?? collect())->map(function ($o) use ($used) {
                $row = $o->toArray();
                $row['used'] = $used[$o->label] ?? 0;

                return $row;
            })->values();
            $groups[] = ['key' => $key, 'title' => $title, 'options' => $list];
        }

        return Inertia::render('Admin/Options/Index', ['groups' => $groups]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'group' => ['required', Rule::in(array_keys(BrandOptions::GROUPS))],
            'label' => ['required', 'string', 'max:100',
                Rule::unique('form_options', 'label')->where('group', $request->input('group'))],
            'label_si' => ['nullable', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $option = new FormOption();
        $option->forceFill([
            'group' => $data['group'],
            'label' => trim($data['label']),
            'label_si' => ($data['label_si'] ?? '') !== '' ? trim($data['label_si']) : null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ])->save();

        return back();
    }

    /** Rename: the new English name is also written to brands that already chose it. */
    public function update(Request $request, FormOption $option): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100',
                Rule::unique('form_options', 'label')->where('group', $option->group)->ignore($option->id)],
            'label_si' => ['nullable', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $option->label;
        $new = trim($data['label']);

        DB::transaction(function () use ($option, $data, $old, $new, $request) {
            $option->forceFill([
                'label' => $new,
                'label_si' => ($data['label_si'] ?? '') !== '' ? trim($data['label_si']) : null,
                'sort_order' => $data['sort_order'] ?? $option->sort_order,
                'is_active' => $request->boolean('is_active'),
            ])->save();

            if ($old !== $new) {
                $this->replaceInBrands($option->group, $old, $new);
            }
        });

        return back();
    }

    /** Delete: brands that chose it lose that choice and pick again when they edit their profile. */
    public function destroy(FormOption $option): RedirectResponse
    {
        DB::transaction(function () use ($option) {
            $this->replaceInBrands($option->group, $option->label, null);
            $option->delete();
        });

        return back();
    }

    /** how many brands use each option of a group */
    private function usage(string $group): array
    {
        [$column, $isList] = self::COLUMNS[$group];
        $counts = [];

        foreach (Brand::query()->get(['id', $column]) as $brand) {
            $value = $brand->{$column};
            foreach ($isList ? (array) $value : [$value] as $item) {
                if (is_string($item) && $item !== '') {
                    $counts[$item] = ($counts[$item] ?? 0) + 1;
                }
            }
        }

        return $counts;
    }

    private function replaceInBrands(string $group, string $old, ?string $new): void
    {
        [$column, $isList] = self::COLUMNS[$group];

        foreach (Brand::query()->get(['id', $column]) as $brand) {
            $value = $brand->{$column};

            if ($isList) {
                $list = (array) $value;
                if (! in_array($old, $list, true)) {
                    continue;
                }
                $list = array_map(fn ($x) => $x === $old ? $new : $x, $list);
                $list = array_values(array_unique(array_filter($list, fn ($x) => $x !== null)));
                DB::table('brands')->where('id', $brand->id)->update([$column => json_encode($list)]);
            } elseif ($value === $old) {
                DB::table('brands')->where('id', $brand->id)->update([$column => $new]);
            }
        }
    }
}