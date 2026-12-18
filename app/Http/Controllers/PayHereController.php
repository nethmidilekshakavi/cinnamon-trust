<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Card payment through PayHere (Sri Lankan gateway), SANDBOX in this prototype.
 * The order is created first (stock reserved) with payment_method "payhere:pending".
 * PayHere's server callback (notify) marks it "payhere:paid". A cancelled payment cancels the order and restores stock.
 */
class PayHereController extends Controller
{
    public function start(Request $request, Product $product, array $data): RedirectResponse
    {
        $order = DB::transaction(function () use ($request, $product, $data) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $locked->loadMissing('brand');
            $quantity = (int) $data['quantity'];

            if (! $locked->is_published
                || $locked->stock < $quantity
                || $locked->isExpired()
                || ($locked->brand && $locked->brand->user_id === $request->user()->id)) {
                throw ValidationException::withMessages(['quantity' => 'This product cannot be ordered right now.']);
            }

            $locked->decrement('stock', $quantity);

            $order = Order::create([
                'user_id' => $request->user()->id,
                'brand_id' => $locked->brand_id,
                'product_id' => $locked->id,
                'product_name' => $locked->name,
                'product_size' => $locked->net_quantity.' '.$locked->unit,
                'unit_price' => $locked->effective_price,
                'quantity' => $quantity,
                'total' => number_format((float) $locked->effective_price * $quantity, 2, '.', ''),
                'shipping_name' => $data['shipping_name'],
                'shipping_address' => $data['shipping_address'],
                'shipping_city' => $data['shipping_city'],
                'shipping_postal_code' => $data['shipping_postal_code'] ?? null,
                'shipping_country' => $data['shipping_country'],
                'status' => Order::PLACED,
                'payment_method' => 'payhere:pending',
                'placed_at' => now(),
            ]);

            $order->update(['order_number' => 'CT-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT)]);

            return $order;
        });

        return redirect()->route('payhere.pay', $order);
    }

    public function pay(Request $request, Order $order): Response|RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->payment_method !== 'payhere:pending' || $order->status !== Order::PLACED) {
            return redirect()->route('orders.show', $order);
        }

       $merchantId = trim((string) config('services.payhere.merchant_id'));
        [$currency, $amount] = $this->payAmount($order);
        $names = preg_split('/\s+/', trim($order->shipping_name), 2);

        $fields = [
            'merchant_id' => $merchantId,
            'return_url' => route('payhere.return', $order),
            'cancel_url' => route('payhere.cancel', $order),
            'notify_url' => url('/payhere/notify'),
            'order_id' => $order->order_number,
            'items' => $order->product_name,
            'currency' => $currency,
            'amount' => $amount,
            'first_name' => $names[0] ?? 'Buyer',
            'last_name' => $names[1] ?? '-',
            'email' => $request->user()->email,
            'phone' => '0770000000',
            'address' => $order->shipping_address,
            'city' => $order->shipping_city,
            'country' => $order->shipping_country,
            'hash' => $this->checkoutHash($merchantId, $order->order_number, $amount, $currency),
        ];

        return Inertia::render('Checkout/PayHere', [
            'action' => config('services.payhere.sandbox')
                ? 'https://sandbox.payhere.lk/pay/checkout'
                : 'https://www.payhere.lk/pay/checkout',
            'fields' => $fields,
            'orderNumber' => $order->order_number,
        ]);
    }

    public function returned(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        // Local demo only: the server callback cannot reach localhost, so (sandbox + flag) we trust the return.
        if (config('services.payhere.trust_return')
            && config('services.payhere.sandbox')
            && $order->payment_method === 'payhere:pending') {
            $order->update(['payment_method' => 'payhere:paid']);
        }

        return redirect()->route('orders.show', [$order, 'placed' => 1]);
    }

    public function cancelled(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $this->cancelAndRestock($order);

        return redirect()->route('market.index');
    }

    public function notify(Request $request): HttpResponse
    {
        $merchantId = (string) $request->input('merchant_id');
        $orderNumber = (string) $request->input('order_id');
        $amount = (string) $request->input('payhere_amount');
        $currency = (string) $request->input('payhere_currency');
        $status = (string) $request->input('status_code');

        $expected = strtoupper(md5(
            $merchantId.$orderNumber.$amount.$currency.$status.strtoupper(md5((string) config('services.payhere.secret')))
        ));

        if ($merchantId !== (string) config('services.payhere.merchant_id')
            || ! hash_equals($expected, strtoupper((string) $request->input('md5sig')))) {
            return response('invalid signature', 400);
        }

        $order = Order::where('order_number', $orderNumber)->first();
        if (! $order) {
            return response('unknown order', 404);
        }

        [$expectedCurrency, $expectedAmount] = $this->payAmount($order);

        if ($status === '2' && $currency === $expectedCurrency && abs((float) $amount - (float) $expectedAmount) < 0.01) {
            if ($order->payment_method === 'payhere:pending') {
                $order->update(['payment_method' => 'payhere:paid']);
            }
        } elseif (in_array($status, ['-1', '-2'], true)) {
            $this->cancelAndRestock($order);
        }

        return response('OK');
    }

    private function cancelAndRestock(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $fresh = Order::whereKey($order->id)->lockForUpdate()->first();

            if ($fresh && $fresh->payment_method === 'payhere:pending' && $fresh->status === Order::PLACED) {
                $fresh->update(['status' => Order::CANCELLED, 'cancelled_at' => now()]);
                Product::whereKey($fresh->product_id)->increment('stock', $fresh->quantity);
            }
        });
    }

    /** Sri Lankan buyers pay in rupees (LKR), everyone else in USD. */
    private function payAmount(Order $order): array
    {
        $country = strtolower(trim((string) $order->shipping_country));

        if (in_array($country, ['sri lanka', 'srilanka', 'lk', 'lka'], true)) {
            $rate = (float) config('services.payhere.lkr_rate', 300);

            return ['LKR', number_format((float) $order->total * $rate, 2, '.', '')];
        }

        return ['USD', number_format((float) $order->total, 2, '.', '')];
    }

   private function checkoutHash(string $merchantId, string $orderId, string $amount, string $currency): string
   {
       $secret = trim((string) config('services.payhere.secret'));

       return strtoupper(md5(
           $merchantId . $orderId . $amount . $currency . strtoupper(md5($secret))
       ));
   }
}
