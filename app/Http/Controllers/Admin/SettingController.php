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