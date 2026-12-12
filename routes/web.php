<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SellerOrderController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\EnsureUserHasBrand;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\CollectorController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SmsController;
use App\Http\Controllers\VerifyController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\StudyController;
use App\Http\Controllers\ProfilePhotoController;

Route::get('/', function (\Illuminate\Http\Request $request) {
    if ($request->user()) {
        return redirect()->route('dashboard');
    }

    return app(\App\Http\Controllers\HomeController::class)->index($request);
})->name('home');

// Public batch verification (QR codes point here). No login needed.
Route::get('/verify', [VerifyController::class, 'index'])->name('verify.index');
Route::post('/verify', [VerifyController::class, 'lookup'])->name('verify.lookup');
Route::get('/verify/{code}', [VerifyController::class, 'show'])->name('verify.show');

// After login, each role goes to its own home page.
Route::get('/dashboard', function (Request $request) {
    if ($request->user()->is_admin) {
        return redirect()->route('admin.dashboard');
    }

    return match ($request->user()->role) {
        'collector' => redirect()->route('collector.home'),
        'buyer' => ((auth()->user()->brand || auth()->user()->account_type === 'seller') ? redirect()->route('seller.dashboard') : redirect()->route('market.index')),
        default => redirect()->route('batches.index'),
    };
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // SMS simulator: growers and collectors (role is checked in the controller).
    Route::get('/sms', [SmsController::class, 'index'])->name('sms.index');
    Route::post('/sms', [SmsController::class, 'store'])->name('sms.store');
    Route::get('/sms/guide', [SmsController::class, 'guide'])->name('sms.guide');

        Route::post('/profile/photo', [ProfilePhotoController::class, 'update'])->name('profile.photo.update');
        Route::delete('/profile/photo', [ProfilePhotoController::class, 'destroy'])->name('profile.photo.destroy');
});

// Grower area.
Route::middleware(['auth', 'role:grower'])->group(function () {
    Route::get('/batches', [BatchController::class, 'index'])->name('batches.index');
    Route::get('/batches/create', [BatchController::class, 'create'])->name('batches.create');
    Route::post('/batches', [BatchController::class, 'store'])->name('batches.store');
    Route::post('/batches/{batch}/handover', [BatchController::class, 'handover'])->name('batches.handover');
});

// Collector area.
Route::middleware(['auth', 'role:collector'])->group(function () {
    Route::get('/collector', [CollectorController::class, 'index'])->name('collector.home');
    Route::post('/collector/handovers/{batch}/confirm', [CollectorController::class, 'confirm'])->name('collector.confirm');
});

// Buyer home is the verification page.
Route::middleware(['auth', 'role:buyer'])
    ->get('/buyer', [VerifyController::class, 'index'])
    ->name('buyer.home');


// Usability study (RQ1)
Route::get('/study', [StudyController::class, 'index'])->name('study.index');
Route::post('/study/trials', [StudyController::class, 'store'])->name('study.store');
Route::get('/study/trials/{trial}', [StudyController::class, 'show'])->name('study.show');
Route::post('/study/trials/{trial}/start', [StudyController::class, 'start'])->name('study.start');
Route::post('/study/trials/{trial}/giveup', [StudyController::class, 'giveUp'])->name('study.giveup');
Route::get('/study/sus', [StudyController::class, 'susForm'])->name('study.sus');
Route::post('/study/sus', [StudyController::class, 'susStore'])->name('study.sus.store');
Route::get('/study/results', [StudyController::class, 'results'])->name('study.results');
Route::get('/study/export', [StudyController::class, 'export'])->name('study.export');

Route::middleware('auth')->group(function () {
    Route::get('/sell', [BrandController::class, 'create'])->name('seller.create');
    Route::post('/sell', [BrandController::class, 'store'])->name('seller.store');
    Route::get('/seller/dashboard', [BrandController::class, 'dashboard'])->name('seller.dashboard');
});
Route::middleware(['auth', EnsureUserHasBrand::class])->prefix('seller')->name('seller.')->group(function () {
    Route::resource('products', ProductController::class)->except(['show']);
});
// Public marketplace (no login needed)
Route::get('/market', [MarketController::class, 'index'])->name('market.index');
Route::get('/market/{product:slug}', [MarketController::class, 'show'])->name('market.show');
Route::get('/brands/{brand:slug}', [MarketController::class, 'brand'])->name('market.brand');
// Buying (login needed)
Route::middleware('auth')->group(function () {
    Route::get('/checkout/{product:slug}', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout/{product:slug}', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/received', [OrderController::class, 'received'])->name('orders.received');
    Route::post('/orders/{order}/review', [\App\Http\Controllers\ReviewController::class, 'store'])->name('orders.review');
});

// Selling: orders for my brand
Route::middleware(['auth', EnsureUserHasBrand::class])->prefix('seller')->name('seller.')->group(function () {
    Route::get('/orders', [SellerOrderController::class, 'index'])->name('orders.index');
    Route::get('/brand', [\App\Http\Controllers\SellerBrandController::class, 'edit'])->name('brand.edit');
    Route::put('/brand', [\App\Http\Controllers\SellerBrandController::class, 'update'])->name('brand.update');
    Route::post('/logo', [\App\Http\Controllers\BrandLogoController::class, 'store'])->name('logo.store');
    Route::delete('/logo', [\App\Http\Controllers\BrandLogoController::class, 'destroy'])->name('logo.destroy');
    Route::get('/stats', function () {
        $brandId = auth()->user()->brand->id;
        $orders = fn () => \App\Models\Order::where('brand_id', $brandId);
        $reviews = fn () => \App\Models\Review::where('brand_id', $brandId);

        return response()->json([
            'orders' => [
                'total' => $orders()->count(),
                'to_ship' => $orders()->where('status', 'placed')->count(),
                'shipped' => $orders()->where('status', 'shipped')->count(),
                'delivered' => $orders()->where('status', 'delivered')->count(),
            ],
            'revenue' => (float) $orders()->where('status', 'delivered')->sum('total'),
            'rating' => [
                'average' => round((float) $reviews()->avg('rating'), 1),
                'count' => $reviews()->count(),
            ],
            'low_stock' => \App\Models\Product::where('brand_id', $brandId)->where('stock', '<=', 5)
                ->orderBy('stock')->take(5)->get(['id', 'name', 'stock']),
            'recent' => $orders()->latest('id')->take(5)
                ->get(['id', 'order_number', 'product_name', 'quantity', 'total', 'status', 'placed_at']),
        ]);
    })->name('stats');
    Route::post('/orders/{order}/ship', [SellerOrderController::class, 'ship'])->name('orders.ship');
});
Route::middleware('auth')->get('/me/role', function () {
    $brand = auth()->user()->brand;

    return response()->json(['brand' => $brand ? ['name' => $brand->name, 'slug' => $brand->slug] : null]);
})->name('me.role');

Route::middleware('guest')->get('/start/{path}', function (string $path) {
    session(['intent' => $path]);

    return redirect()->route('register');
})->where('path', 'buyer|seller')->name('start');

Route::middleware('auth')->post('/sell/brand', [\App\Http\Controllers\SellerBrandController::class, 'store'])->name('seller.brand.store');

require __DIR__.'/auth.php';

// Owner / admin: approve or decline new brands
Route::middleware(['auth', \App\Http\Middleware\EnsureUserIsAdmin::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/brands', [\App\Http\Controllers\Admin\BrandApprovalController::class, 'index'])->name('brands.index');
    Route::get('/brands/{brand}', [\App\Http\Controllers\Admin\BrandApprovalController::class, 'show'])->name('brands.show');
    Route::post('/brands/{brand}/approve', [\App\Http\Controllers\Admin\BrandApprovalController::class, 'approve'])->name('brands.approve');
    Route::post('/brands/{brand}/decline', [\App\Http\Controllers\Admin\BrandApprovalController::class, 'decline'])->name('brands.decline');
    Route::post('/brands/{brand}/message', [\App\Http\Controllers\Admin\BrandApprovalController::class, 'message'])->name('brands.message');
    Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/categories', [\App\Http\Controllers\Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [\App\Http\Controllers\Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [\App\Http\Controllers\Admin\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [\App\Http\Controllers\Admin\CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::post('/categories/{category}/image', [\App\Http\Controllers\Admin\CategoryController::class, 'image'])->name('categories.image');
    Route::delete('/categories/{category}/image', [\App\Http\Controllers\Admin\CategoryController::class, 'removeImage'])->name('categories.image.remove');
    Route::get('/options', [\App\Http\Controllers\Admin\FormOptionController::class, 'index'])->name('options.index');
    Route::post('/options', [\App\Http\Controllers\Admin\FormOptionController::class, 'store'])->name('options.store');
    Route::put('/options/{option}', [\App\Http\Controllers\Admin\FormOptionController::class, 'update'])->name('options.update');
    Route::delete('/options/{option}', [\App\Http\Controllers\Admin\FormOptionController::class, 'destroy'])->name('options.destroy');
    Route::get('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');
});

// Approved seller: printable welcome card
Route::middleware(['auth', EnsureUserHasBrand::class])->get('/seller/welcome-card', [\App\Http\Controllers\SellerCardController::class, 'show'])->name('seller.card');

// Seller reply to the Cinnamon Trust team about the application
Route::middleware('auth')->post('/seller/brand/message', [\App\Http\Controllers\SellerMessageController::class, 'store'])->name('seller.brand.message');


Route::post('/payhere/notify', [\App\Http\Controllers\PayHereController::class, 'notify'])->name('payhere.notify');
Route::middleware('auth')->group(function () {
    Route::get('/payhere/pay/{order}', [\App\Http\Controllers\PayHereController::class, 'pay'])->name('payhere.pay');
    Route::get('/payhere/return/{order}', [\App\Http\Controllers\PayHereController::class, 'returned'])->name('payhere.return');
    Route::get('/payhere/cancel/{order}', [\App\Http\Controllers\PayHereController::class, 'cancelled'])->name('payhere.cancel');
});

Route::get('/about', fn () => \Inertia\Inertia::render('About'))->name('about');

// Public brand list for the chat assistant (approved brands only, no private data)
Route::get('/chatbot/brands', [\App\Http\Controllers\ChatbotController::class, 'brands'])->middleware('throttle:60,1')->name('chatbot.brands');

Route::get('/payhere-test', function () {
    $id     = trim((string) config('services.payhere.merchant_id'));
    $secret = trim((string) config('services.payhere.secret'));
    $order  = 'TEST' . time();
    $amount = '100.00';
    $cur    = 'LKR';
    $hash   = strtoupper(md5($id . $order . $amount . $cur . strtoupper(md5($secret))));
    $url    = url('/');

    return response(<<<HTML
    <p>merchant_id: {$id} | secret length: " . strlen($secret) . "</p>
    <form method="post" action="https://sandbox.payhere.lk/pay/checkout">
      <input type="hidden" name="merchant_id" value="{$id}">
      <input type="hidden" name="return_url" value="{$url}">
      <input type="hidden" name="cancel_url" value="{$url}">
      <input type="hidden" name="notify_url" value="{$url}/payhere/notify">
      <input type="hidden" name="order_id" value="{$order}">
      <input type="hidden" name="items" value="Test item">
      <input type="hidden" name="currency" value="{$cur}">
      <input type="hidden" name="amount" value="{$amount}">
      <input type="hidden" name="first_name" value="Test">
      <input type="hidden" name="last_name" value="User">
      <input type="hidden" name="email" value="test@example.com">
      <input type="hidden" name="phone" value="0771234567">
      <input type="hidden" name="address" value="No 1, Test Road">
      <input type="hidden" name="city" value="Colombo">
      <input type="hidden" name="country" value="Sri Lanka">
      <input type="hidden" name="hash" value="{$hash}">
      <button type="submit">Pay test</button>

    </form>
    HTML);
});
