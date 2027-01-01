<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CheckoutRequest;
use App\Services\Ordering\Cart;
use App\Services\Ordering\DeliveryFeeCalculator;
use App\Services\Ordering\OrderPlacer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    private const PENDING_CHECKOUT_KEY = 'customer.checkout.pending';

    public function show(Request $request, Cart $cart, DeliveryFeeCalculator $fees): View|RedirectResponse
    {
        $request->session()->forget(self::PENDING_CHECKOUT_KEY);

        $merchant = $cart->merchant();
        $lines = $cart->lines();

        if (! $merchant || $lines->isEmpty()) {
            $cart->clear();

            return redirect()->route('customer.services')->with('status', __('Your cart is empty. Add something first.'));
        }

        $type = $merchant->shop_type->value === 'restaurant' ? OrderType::FoodOrder : OrderType::ShoppingOrder;

        return view('customer.checkout', [
            'merchant' => $merchant,
            'lines' => $lines,
            'subtotal' => round($lines->sum('line_total'), 2),
            // Fee before an address is known; the final fee uses the real distance.
            'baseFee' => $fees->quote($type, null, null, null, null)['fee'],
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->latest('created_at')->get(),
            'mockPaymentEnabled' => $this->mockPaymentEnabled(),
            'isFoodOrder' => $type === OrderType::FoodOrder,
        ]);
    }

    public function store(CheckoutRequest $request, Cart $cart, OrderPlacer $placer): RedirectResponse
    {
        if (! $this->mockPaymentEnabled()) {
            return back()->withErrors([
                'payment_method' => __('Online payment is not available until a payment provider is connected.'),
            ]);
        }

        if ($request->validated('payment_method') !== PaymentMethod::Golis->value) {
            return back()->withErrors([
                'payment_method' => __('Only the Golis test payment is available in this checkout.'),
            ])->withInput();
        }

        $merchant = $cart->merchant();
        $lines = $cart->lines();

        if (! $merchant || $lines->isEmpty()) {
            $cart->clear();

            return redirect()->route('customer.services')->with('status', __('Your cart is empty. Add something first.'));
        }

        $deliveryData = $request->deliveryData();
        $placer->merchantOrderSummary($cart, $deliveryData);

        $request->session()->put(self::PENDING_CHECKOUT_KEY, [
            'data' => $deliveryData,
            'cart_signature' => $this->cartSignature($cart),
            'quoted_total' => null,
        ]);

        return redirect()->route('customer.checkout.payment');
    }

    public function payment(Request $request, Cart $cart, OrderPlacer $placer): View|RedirectResponse
    {
        abort_unless($this->mockPaymentEnabled(), 404);

        $pending = $this->pendingCheckout($request, $cart);

        if (! $pending) {
            $request->session()->forget(self::PENDING_CHECKOUT_KEY);

            return redirect()->route('customer.checkout')->with('status', __('Your checkout expired. Please review your delivery details again.'));
        }

        $summary = $placer->merchantOrderSummary($cart, $pending['data']);
        $pending['quoted_total'] = number_format($summary['total_amount'], 2, '.', '');
        $request->session()->put(self::PENDING_CHECKOUT_KEY, $pending);

        return view('customer.checkout-payment', [
            'merchant' => $summary['merchant'],
            'lines' => $summary['lines'],
            'subtotal' => $summary['subtotal'],
            'deliveryFee' => $summary['delivery_fee'],
            'totalAmount' => $summary['total_amount'],
            'deliveryData' => $pending['data'],
        ]);
    }

    public function completeTestPayment(Request $request, Cart $cart, OrderPlacer $placer): RedirectResponse
    {
        abort_unless($this->mockPaymentEnabled(), 404);

        $pending = $this->pendingCheckout($request, $cart);

        if (! $pending) {
            $request->session()->forget(self::PENDING_CHECKOUT_KEY);

            return redirect()->route('customer.checkout')->with('status', __('Your checkout expired. Please review your delivery details again.'));
        }

        if (! is_string($pending['quoted_total'])) {
            return redirect()->route('customer.checkout.payment');
        }

        if (($pending['data']['payment_method'] ?? null) !== PaymentMethod::Golis->value) {
            $request->session()->forget(self::PENDING_CHECKOUT_KEY);

            return redirect()->route('customer.checkout')->withErrors([
                'payment_method' => __('Only the Golis test payment is available in this checkout.'),
            ]);
        }

        $summary = $placer->merchantOrderSummary($cart, $pending['data']);
        $currentTotal = number_format($summary['total_amount'], 2, '.', '');

        if (! hash_equals($pending['quoted_total'], $currentTotal)) {
            $pending['quoted_total'] = $currentTotal;
            $request->session()->put(self::PENDING_CHECKOUT_KEY, $pending);

            return redirect()->route('customer.checkout.payment')
                ->with('status', __('The total changed. Review the updated amount before confirming the test payment.'));
        }

        $order = $placer->placeMerchantOrderAfterPayment(
            $request->user(),
            $cart,
            $pending['data'],
            'TEST-'.Str::upper((string) Str::uuid()),
        );

        $request->session()->forget(self::PENDING_CHECKOUT_KEY);

        return redirect()->route('customer.orders.show', $order)
            ->with('status', __('Test payment completed. Order :order was sent to the shop.', ['order' => $order->order_number]));
    }

    /**
     * @return array{data: array<string, mixed>, cart_signature: string, quoted_total: ?string}|null
     */
    private function pendingCheckout(Request $request, Cart $cart): ?array
    {
        $pending = $request->session()->get(self::PENDING_CHECKOUT_KEY);

        if (
            ! is_array($pending)
            || ! is_array($pending['data'] ?? null)
            || ! is_string($pending['cart_signature'] ?? null)
            || ! hash_equals($pending['cart_signature'], $this->cartSignature($cart))
            || ! $cart->merchant()
            || $cart->lines()->isEmpty()
        ) {
            return null;
        }

        return $pending;
    }

    private function cartSignature(Cart $cart): string
    {
        return hash('sha256', serialize([$cart->merchantId(), $cart->quantities()]));
    }

    private function mockPaymentEnabled(): bool
    {
        return config('mdms.payments.mock_enabled') === true
            && app()->environment(['local', 'testing']);
    }
}
