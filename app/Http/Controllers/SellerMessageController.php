<?php

namespace App\Http\Controllers;

use App\Mail\BrandMessageMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SellerMessageController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $brand = $request->user()->brand;
        abort_unless($brand, 404);

        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:1000']]);

        $brand->messages()->create([
            'user_id' => $request->user()->id,
            'from_admin' => false,
            'body' => $data['body'],
        ]);

        try {
            if ($shop = config('mail.from.address')) {
                Mail::to($shop)->send(new BrandMessageMail($brand, $data['body'], false));
            }
        } catch (\Throwable $e) {
            Log::warning('Seller reply email failed: '.$e->getMessage());
        }

        return back();
    }
}