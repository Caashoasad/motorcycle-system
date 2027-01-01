<?php

namespace App\Services\Ordering;

use App\Enums\DeliveryStatus;
use App\Enums\NotificationType;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates an order with everything that belongs to it in ONE transaction:
 * order, order_items (name/price snapshot), deliveries, payments,
 * order_status_history, an optional saved address, and in-app notifications.
 */
class OrderPlacer
{
    public function __construct(
        private readonly DeliveryFeeCalculator $fees,
        private readonly Notifier $notifier,
        private readonly StockKeeper $stock,
    ) {}

    /**
     * @param  array{address: string, latitude: ?float, longitude: ?float, contact_name: string, contact_phone: string, notes: ?string, payment_method: string, save_address?: bool, address_name?: ?string}  $data
     * @return array{merchant: Merchant, lines: Collection<int, array{product: \App\Models\Product, quantity: int, line_total: float}>, subtotal: float, delivery_fee: float, total_amount: float, distance_km: ?float}
     */
    public function merchantOrderSummary(Cart $cart, array $data): array
    {
        $merchant = $cart->merchant();
        $lines = $cart->lines();

        if (! $merchant || $lines->isEmpty()) {
            throw ValidationException::withMessages(['cart' => __('Your cart is empty or the shop is no longer available.')]);
        }

        $type = $merchant->shop_type->value === 'restaurant' ? OrderType::FoodOrder : OrderType::ShoppingOrder;
        $quote = $this->fees->quote($type,
            $merchant->latitude !== null ? (float) $merchant->latitude : null,
            $merchant->longitude !== null ? (float) $merchant->longitude : null,
            $data['latitude'], $data['longitude'],
        );
        $subtotal = round($lines->sum('line_total'), 2);

        return [
            'merchant' => $merchant,
            'lines' => $lines,
            'subtotal' => $subtotal,
            'delivery_fee' => $quote['fee'],
            'total_amount' => round($subtotal + $quote['fee'], 2),
            'distance_km' => $quote['distance_km'],
        ];
    }

    /**
     * Food / shopping order after the payment step has succeeded.
     *
     * @param  array{address: string, latitude: ?float, longitude: ?float, contact_name: string, contact_phone: string, notes: ?string, payment_method: string, save_address?: bool, address_name?: ?string}  $data
     */
    public function placeMerchantOrderAfterPayment(User $customer, Cart $cart, array $data, string $transactionReference): Order
    {
        $summary = $this->merchantOrderSummary($cart, $data);
        $merchant = $summary['merchant'];
        $lines = $summary['lines'];
        $type = $merchant->shop_type->value === 'restaurant' ? OrderType::FoodOrder : OrderType::ShoppingOrder;

        $order = DB::transaction(function () use ($customer, $merchant, $lines, $data, $type, $summary, $transactionReference) {
            $taken = $this->stock->take($lines);

            $order = $this->createOrder($customer, [
                'merchant_id' => $merchant->id,
                'order_type' => $type,
                'pickup_address' => $merchant->address,
                'pickup_district' => $merchant->district?->value,
                'pickup_latitude' => $merchant->latitude,
                'pickup_longitude' => $merchant->longitude,
                'pickup_contact_name' => $merchant->shop_name,
                'pickup_contact_phone' => $merchant->owner?->phone,
                'delivery_address' => $data['address'],
                'delivery_district' => $data['district'] ?? null,
                'delivery_latitude' => $data['latitude'],
                'delivery_longitude' => $data['longitude'],
                'delivery_contact_name' => $data['contact_name'],
                'delivery_contact_phone' => $data['contact_phone'],
                'subtotal' => $summary['subtotal'],
                'delivery_fee' => $summary['delivery_fee'],
                'total_amount' => $summary['total_amount'],
                'notes' => $data['notes'] ?? null,
            ], $summary['distance_km'], $data['payment_method'], PaymentStatus::Paid, $transactionReference);

            $order->items()->createMany($lines->map(fn (array $line) => [
                'product_id' => $line['product']->id,
                'product_name' => $line['product']->product_name,
                'size' => $line['size'],
                'color' => $line['color'],
                'stock_taken' => in_array($line['key'], $taken, true),
                'quantity' => $line['quantity'],
                'unit_price' => $line['product']->price,
                'subtotal' => $line['line_total'],
            ])->all());

            $this->maybeSaveAddress($customer, $data);

            if ($merchant->user_id) {
                $this->notify($merchant->user_id, 'New order '.$order->order_number,
                    "{$lines->sum('quantity')} item(s) for {$data['contact_name']}. Payment received. Please confirm and prepare it.");
            }

            return $order;
        });

        $cart->clear();

        return $order;
    }

    /**
     * Parcel delivery / personal pickup (no merchant).
     *
     * @param  array<string, mixed>  $data  validated DeliveryRequestRequest data
     */
    public function placeDeliveryRequest(User $customer, OrderType $type, array $data): Order
    {
        $quote = $this->fees->quote($type,
            $data['pickup_latitude'], $data['pickup_longitude'],
            $data['latitude'], $data['longitude'],
        );

        return DB::transaction(function () use ($customer, $type, $data, $quote) {
            $order = $this->createOrder($customer, [
                'merchant_id' => null,
                'order_type' => $type,
                'pickup_address' => $data['pickup_address'],
                'pickup_district' => $data['pickup_district'],
                'pickup_latitude' => $data['pickup_latitude'],
                'pickup_longitude' => $data['pickup_longitude'],
                'pickup_contact_name' => $data['pickup_contact_name'],
                'pickup_contact_phone' => $data['pickup_contact_phone'],
                'delivery_address' => $data['address'],
                'delivery_district' => $data['district'] ?? null,
                'delivery_latitude' => $data['latitude'],
                'delivery_longitude' => $data['longitude'],
                'delivery_contact_name' => $data['contact_name'],
                'delivery_contact_phone' => $data['contact_phone'],
                'subtotal' => 0,
                'delivery_fee' => $quote['fee'],
                'total_amount' => $quote['fee'],
                'notes' => $data['notes'] ?? null,
            ], $quote['distance_km'], $data['payment_method']);

            $this->maybeSaveAddress($customer, $data);

            return $order;
        });
    }

    private function createOrder(
        User $customer,
        array $attributes,
        ?float $distanceKm,
        string $paymentMethod,
        PaymentStatus $paymentStatus = PaymentStatus::Pending,
        ?string $transactionReference = null,
    ): Order {
        $platformFee = $distanceKm !== null && $distanceKm > 4
            ? 0.15
            : 0.08;
        $merchantCommission = isset($attributes['merchant_id']) && $attributes['merchant_id'] !== null
            ? 0.10
            : 0.00;
        $driverEarnings = max(0, (float) $attributes['delivery_fee'] - $platformFee);

        $order = Order::create($attributes + [
            'order_number' => $this->newOrderNumber(),
            'customer_id' => $customer->id,
            'status' => OrderStatus::Pending,
            'platform_fee' => $platformFee,
            'merchant_commission' => $merchantCommission,
            'driver_earnings' => round($driverEarnings, 2),
        ]);

        $order->delivery()->create([
            'distance_km' => $distanceKm,
            'delivery_status' => DeliveryStatus::Pending,
        ]);

        $order->payments()->create([
            'payment_method' => PaymentMethod::from($paymentMethod),
            'amount' => $order->total_amount,
            'transaction_reference' => $transactionReference,
            'payment_status' => $paymentStatus,
            'paid_at' => $paymentStatus === PaymentStatus::Paid ? now() : null,
        ]);

        $order->statusHistory()->create([
            'status' => OrderStatus::Pending->value,
            'changed_by' => $customer->id,
            'description' => 'Order placed by customer',
        ]);

        $this->notify($customer->id, 'Order '.$order->order_number.' placed',
            $order->order_type->englishLabel().' received. We will notify you as it progresses.', NotificationType::Order);

        return $order;
    }

    private function maybeSaveAddress(User $customer, array $data): void
    {
        // Merchant orders: the "call me" number. Parcel/pickup: the sender (pickup) number.
        $this->rememberPhone($customer, $data['pickup_contact_phone'] ?? $data['contact_phone'] ?? null);

        if (empty($data['save_address']) || ! empty($data['address_id'])) {
            return;
        }

        $isFirst = ! $customer->addresses()->exists();

        $customer->addresses()->create([
            'address_name' => $data['address_name'] ?: __('Saved address'),
            'full_address' => $data['address'],
            'district' => $data['district'] ?? null,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'is_default' => $isFirst,
        ]);
    }

    /**
     * Customers register with email only. The first phone they give at checkout
     * becomes their account phone, so later orders are pre-filled, unless another
     * account already uses that number.
     */
    private function rememberPhone(User $customer, ?string $phone): void
    {
        if ($customer->phone || ! $phone || User::where('phone', $phone)->exists()) {
            return;
        }

        $customer->forceFill(['phone' => $phone])->save();
    }

    private function notify(int $userId, string $title, string $message, NotificationType $type = NotificationType::Order): void
    {
        $this->notifier->send($userId, $title, $message, $type);
    }
    /** e.g. MD-261214-7KQ2X: date for humans, random suffix for uniqueness. */
    private function newOrderNumber(): string
    {
        do {
            $number = 'MD-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
