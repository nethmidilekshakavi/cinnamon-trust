<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Support\BrandOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SellerBrandController extends Controller
{
    private const MAX_GALLERY = 6;
    private const MAX_CERTIFICATES = 4;

    /** Register a brand. */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->brand) {
            return redirect()->route('seller.dashboard');
        }

        $data = $this->validated($request, null);

        $brand = new Brand();
        $brand->user_id = $request->user()->id;
        $brand->status = 'pending';
        $this->fillBrand($brand, $data, $request);
        $brand->save();

        return redirect()->route('seller.dashboard');
    }

    /** The brand profile page. */
    public function edit(Request $request): Response
    {
        $brand = $request->user()->brand;

        return Inertia::render('Seller/EditBrand', [
            'brand' => $brand->only([
                'id', 'name', 'slug', 'description', 'district', 'address', 'contact_phone', 'website', 'logo_path',
                'country', 'category', 'brand_type', 'tagline', 'year_established',
                'business_type', 'business_reg_no', 'postal_code',
                'business_email', 'whatsapp', 'facebook_url', 'instagram_url', 'linkedin_url',
                'target_markets', 'shipping_methods', 'accepts_bulk', 'moq',
                'certifications', 'certificate_files', 'quality_description',
                'cover_path', 'gallery',
            ]),
            'options' => BrandOptions::all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $brand = $request->user()->brand;
        $data = $this->validated($request, $brand);

        $this->fillBrand($brand, $data, $request);
        $brand->save();

        if ($brand->status === 'declined') {
            $brand->forceFill(['status' => 'pending', 'decline_reason' => null])->save();
        }

        if ($brand->status !== 'approved') {
            return redirect()->route('seller.dashboard');
        }

        return back();
    }

    private function fillBrand(Brand $brand, array $data, Request $request): void
    {
        $bulk = (bool) ($data['accepts_bulk'] ?? false);

        $brand->forceFill([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'district' => $data['district'],
            'address' => $data['address'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
            'website' => $data['website'] ?? null,
            'country' => $data['country'] ?? $brand->country ?? 'Sri Lanka',
            'category' => $data['category'] ?? null,
            'brand_type' => $data['brand_type'] ?? null,
            'tagline' => $data['tagline'] ?? null,
            'year_established' => $data['year_established'] ?? null,
            'business_type' => $data['business_type'] ?? null,
            'business_reg_no' => $data['business_reg_no'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
            'business_email' => $data['business_email'] ?? null,
            'whatsapp' => $data['whatsapp'] ?? null,
            'facebook_url' => $data['facebook_url'] ?? null,
            'instagram_url' => $data['instagram_url'] ?? null,
            'linkedin_url' => $data['linkedin_url'] ?? null,
            'target_markets' => array_values($data['target_markets'] ?? []),
            'shipping_methods' => array_values($data['shipping_methods'] ?? []),
            'accepts_bulk' => $bulk,
            'moq' => $bulk ? ($data['moq'] ?? null) : null,
            'certifications' => array_values($data['certifications'] ?? []),
            'quality_description' => $data['quality_description'] ?? null,
        ]);

        $disk = Storage::disk('public');

        // logo and cover: one file each
        foreach (['logo' => ['logo_path', 'brand-logos'], 'cover' => ['cover_path', 'brand-covers']] as $input => [$column, $folder]) {
            if ($request->hasFile($input)) {
                if ($brand->{$column}) {
                    $disk->delete($brand->{$column});
                }
                $brand->{$column} = $request->file($input)->store($folder, 'public');
            } elseif ($request->boolean('remove_'.$input) && $brand->{$column}) {
                $disk->delete($brand->{$column});
                $brand->{$column} = null;
            }
        }

        // gallery images and certificate files: keep, remove some, add new
        foreach (['gallery' => ['gallery', 'remove_gallery', 'brand-gallery'],
                  'certificate_files' => ['certificate_files', 'remove_certificates', 'brand-certificates']] as $input => [$column, $removeKey, $folder]) {
            $kept = (array) ($brand->{$column} ?? []);
            $remove = array_values(array_intersect((array) $request->input($removeKey, []), $kept));

            foreach ($remove as $path) {
                $disk->delete($path);
            }
            $kept = array_values(array_diff($kept, $remove));

            foreach ((array) $request->file($input, []) as $file) {
                $kept[] = $file->store($folder, 'public');
            }

            $brand->{$column} = $kept;
        }
    }

    private function validated(Request $request, ?Brand $brand): array
    {
        $phone = ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()\-]{7,25}$/'];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('brands', 'name')->ignore($brand?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'district' => ['required', Rule::in(Brand::DISTRICTS)],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_phone' => $phone,
            'website' => ['nullable', 'url', 'max:255'],

            'category' => ['nullable', Rule::in(BrandOptions::values('categories'))],
            'brand_type' => ['nullable', Rule::in(BrandOptions::values('brand_types'))],
            'tagline' => ['nullable', 'string', 'max:160'],
            'year_established' => ['nullable', 'integer', 'min:1900', 'max:'.date('Y')],

            'business_type' => ['nullable', Rule::in(BrandOptions::values('business_types'))],
            'business_reg_no' => ['nullable', 'string', 'max:60'],
            'country' => ['nullable', Rule::in(['Sri Lanka'])],
            'postal_code' => ['nullable', 'string', 'max:20'],

            'business_email' => ['nullable', 'email', 'max:255'],
            'whatsapp' => $phone,
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],

            'target_markets' => ['nullable', 'array'],
            'target_markets.*' => [Rule::in(BrandOptions::values('target_markets'))],
            'shipping_methods' => ['nullable', 'array'],
            'shipping_methods.*' => [Rule::in(BrandOptions::values('shipping_methods'))],
            'accepts_bulk' => ['nullable', 'boolean'],
            'moq' => ['nullable', 'integer', 'min:1', 'max:1000000'],

            'certifications' => ['nullable', 'array'],
            'certifications.*' => [Rule::in(BrandOptions::values('certifications'))],
            'certificate_files' => ['nullable', 'array', 'max:'.self::MAX_CERTIFICATES],
            'certificate_files.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'quality_description' => ['nullable', 'string', 'max:2000'],

            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_logo' => ['nullable', 'boolean'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_cover' => ['nullable', 'boolean'],
            'gallery' => ['nullable', 'array', 'max:'.self::MAX_GALLERY],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['string'],
            'remove_certificates' => ['nullable', 'array'],
            'remove_certificates.*' => ['string'],
        ]);

        $this->checkTotal($request, $brand, 'gallery', 'remove_gallery', 'gallery', self::MAX_GALLERY, 'You can keep up to 6 gallery images.');
        $this->checkTotal($request, $brand, 'certificate_files', 'remove_certificates', 'certificate_files', self::MAX_CERTIFICATES, 'You can keep up to 4 certificate files.');

        return $data;
    }

    /** existing files, minus the removed ones, plus the new ones must stay within the limit */
    private function checkTotal(Request $request, ?Brand $brand, string $column, string $removeKey, string $field, int $max, string $message): void
    {
        $existing = (array) ($brand?->{$column} ?? []);
        $removed = array_intersect((array) $request->input($removeKey, []), $existing);
        $new = count((array) $request->file($field, []));

        if (count($existing) - count($removed) + $new > $max) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}