<?php

namespace App\Services\Delivery;

use App\Enums\ApprovalStatus;
use App\Enums\AssignmentStatus;
use App\Enums\DeliveryStatus;
use App\Enums\DriverAvailability;
use App\Enums\NotificationType;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Services\Notifier;
use App\Services\Ordering\StockKeeper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every status change of an order's journey goes through here, so the order,
 * its delivery, driver_assignment_history, order_status_history, the driver's
 * availability and the notifications always stay in step.
 *
 * Merchant orders:  pending → confirmed → preparing → ready (shop)
 *                   → picked_up → on_the_way → delivered (driver)
 * Parcel / pickup:  pending → assigned → picked_up → on_the_way → delivered
 *
 * Rows are locked (SELECT … FOR UPDATE) so two people can't move the same
 * delivery at once, e.g. two admins assigning, or a double-tapped button.
 *
 * Rule violations throw a ValidationException under the "workflow" key, which
 * Laravel turns into a redirect back with that error message.
 */
class DeliveryWorkflow
{
    /** Delivery states in which a driver is busy with the job. */
    public const ACTIVE_DELIVERY = ['assigned', 'accepted', 'picked_up', 'on_the_way'];

    public function __construct(private readonly Notifier $notifier, private readonly StockKeeper $stock) {}

    // ------------------------------------------------------------------
    // Merchant (food / shopping orders)
    // ------------------------------------------------------------------

    public function merchantConfirm(Order $order, User $merchant): void
    {
        $this->merchantStep($order, $merchant, [OrderStatus::Pending], OrderStatus::Confirmed,
            'Order confirmed by the shop', 'The shop has accepted your order.');
    }

    public function merchantPreparing(Order $order, User $merchant): void
    {
        $this->merchantStep($order, $merchant, [OrderStatus::Confirmed], OrderStatus::Preparing,
            'Shop started preparing the order', 'Your order is being prepared.');
    }

    public function merchantReady(Order $order, User $merchant): void
    {
        $order = $this->merchantStep($order, $merchant, [OrderStatus::Confirmed, OrderStatus::Preparing], OrderStatus::Ready,
            'Order ready for pickup', 'Your order is packed and waiting for the driver.');

        if ($driverId = $order->delivery?->driver_id) {
            $this->notifier->send($driverId, "Order {$order->order_number} is ready",
                "{$order->merchant->shop_name} has your pickup ready.", NotificationType::Delivery);
        }
    }

    public function merchantReject(Order $order, User $merchant, string $reason): void
    {
        DB::transaction(function () use ($order, $merchant, $reason) {
            $order = $this->lockOrder($order);
            $this->ensureMerchantOwns($order, $merchant);
            $this->ensureOrderIn($order, [OrderStatus::Pending]);

            $order->update([
                'status' => OrderStatus::Cancelled,
                'cancellation_reason' => $reason,
                'cancelled_by' => $merchant->id,
                'cancelled_at' => now(),
            ]);
            $order->delivery?->update(['delivery_status' => DeliveryStatus::Cancelled]);
            $this->stock->giveBack($order);
            $this->history($order, OrderStatus::Cancelled->value, $merchant, 'Declined by the shop: '.$reason);
        });

        $this->notifier->send($order->customer_id, "Order {$order->order_number} declined",
            "{$order->merchant->shop_name} could not take your order: {$reason}", NotificationType::Order);
    }

    // ------------------------------------------------------------------
    // Admin dispatch
    // ------------------------------------------------------------------

    /** Can a driver be (re)assigned to this order right now? */
    public static function canAssign(Order $order): bool
    {
        $deliveryStatus = $order->delivery?->delivery_status;

        if (! in_array($deliveryStatus, [DeliveryStatus::Pending, DeliveryStatus::Assigned], true)) {
            return false;
        }

        return $order->merchant_id
            ? in_array($order->status, [OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::Ready], true)
            : in_array($order->status, [OrderStatus::Pending, OrderStatus::Assigned], true);
    }

    public function assign(Order $order, User $driver, User $admin): void
    {
        $previousDriverId = null;

        DB::transaction(function () use ($order, $driver, $admin, &$previousDriverId) {
            $order = $this->lockOrder($order);
            $delivery = Delivery::whereKey($order->delivery->id)->lockForUpdate()->first();
            $order->setRelation('delivery', $delivery);

            if (! self::canAssign($order)) {
                $this->fail($order->merchant_id && $order->status === OrderStatus::Pending
                    ? __('The shop has not confirmed this order yet.')
                    : __('A driver can no longer be assigned to this order (:status).', ['status' => $delivery->delivery_status->label()]));
            }

            $this->ensureDriverCanTakeJob($driver);

            if ($delivery->driver_id === $driver->id) {
                $this->fail("{$driver->full_name} is already assigned to this order.");
            }

            // Re-assigning before the first driver accepted: close their assignment.
            if ($delivery->driver_id) {
                $previousDriverId = $delivery->driver_id;
                $delivery->assignments()->create([
                    'driver_id' => $previousDriverId, 'assigned_by' => $admin->id,
                    'assignment_status' => AssignmentStatus::Cancelled, 'assigned_at' => now(),
                ]);
            }

            $delivery->update([
                'driver_id' => $driver->id,
                'delivery_status' => DeliveryStatus::Assigned,
                'assigned_at' => now(),
                'accepted_at' => null,
            ]);
            $delivery->assignments()->create([
                'driver_id' => $driver->id, 'assigned_by' => $admin->id,
                'assignment_status' => AssignmentStatus::Assigned, 'assigned_at' => now(),
            ]);

            if (! $order->merchant_id) {
                $order->update(['status' => OrderStatus::Assigned]);
            }
            $this->history($order, $order->merchant_id ? 'driver_assigned' : OrderStatus::Assigned->value,
                $admin, "Driver {$driver->full_name} assigned");
        });

        if ($previousDriverId) {
            $this->notifier->send($previousDriverId, "Job {$order->order_number} reassigned",
                'This delivery was given to another driver. No action needed.', NotificationType::Delivery);
        }
        $this->notifier->send($driver->id, "New delivery job {$order->order_number}",
            'You have a new job. Open it to accept or decline.', NotificationType::Delivery);
    }

    // ------------------------------------------------------------------
    // Driver
    // ------------------------------------------------------------------

    public function accept(Delivery $delivery, User $driver): void
    {
        $delivery = DB::transaction(function () use ($delivery, $driver) {
            $delivery = $this->lockDelivery($delivery, $driver, [DeliveryStatus::Assigned]);

            $delivery->update(['delivery_status' => DeliveryStatus::Accepted, 'accepted_at' => now()]);
            $delivery->assignments()->create([
                'driver_id' => $driver->id, 'assignment_status' => AssignmentStatus::Accepted, 'assigned_at' => now(),
            ]);
            $driver->driverProfile?->update(['availability' => DriverAvailability::Busy]);
            $this->history($delivery->order, 'driver_accepted', $driver, "{$driver->full_name} accepted the delivery");

            return $delivery;
        });

        $this->notifier->send($delivery->order->customer_id, "Driver found for {$delivery->order->order_number}",
            "{$driver->full_name} will deliver your order.", NotificationType::Delivery);
    }

    public function reject(Delivery $delivery, User $driver, ?string $reason = null): void
    {
        $delivery = DB::transaction(function () use ($delivery, $driver, $reason) {
            $delivery = $this->lockDelivery($delivery, $driver, [DeliveryStatus::Assigned]);
            $order = $delivery->order;

            $delivery->assignments()->create([
                'driver_id' => $driver->id, 'assignment_status' => AssignmentStatus::Rejected, 'assigned_at' => now(),
            ]);
            $delivery->update(['driver_id' => null, 'delivery_status' => DeliveryStatus::Pending, 'assigned_at' => null]);

            if (! $order->merchant_id && $order->status === OrderStatus::Assigned) {
                $order->update(['status' => OrderStatus::Pending]);
            }
            $this->history($order, 'driver_declined', $driver,
                trim("{$driver->full_name} declined the job. ".($reason ?? '')).' Looking for another driver.');

            return $delivery;
        });

        $admins = User::role(UserRole::Admin)->where('status', UserStatus::Active->value)->pluck('id');
        foreach ($admins as $adminId) {
            $this->notifier->send($adminId, "Driver declined {$delivery->order->order_number}",
                "{$driver->full_name} declined this job".($reason ? ": {$reason}" : '.').' Please assign another driver.',
                NotificationType::Delivery);
        }
    }

    public function pickUp(Delivery $delivery, User $driver): void
    {
        $delivery = DB::transaction(function () use ($delivery, $driver) {
            $delivery = $this->lockDelivery($delivery, $driver, [DeliveryStatus::Accepted]);
            $order = $delivery->order;

            if ($order->merchant_id && $order->status !== OrderStatus::Ready) {
                $this->fail(__('The shop has not marked this order as ready yet.'));
            }

            $delivery->update(['delivery_status' => DeliveryStatus::PickedUp, 'picked_up_at' => now()]);
            $order->update(['status' => OrderStatus::PickedUp]);
            $this->history($order, OrderStatus::PickedUp->value, $driver, 'Picked up by '.$driver->full_name);

            return $delivery;
        });

        $this->notifier->send($delivery->order->customer_id, "Order {$delivery->order->order_number} picked up",
            "{$driver->full_name} has collected your order.", NotificationType::Delivery);
    }

    public function onTheWay(Delivery $delivery, User $driver): void
    {
        $delivery = DB::transaction(function () use ($delivery, $driver) {
            $delivery = $this->lockDelivery($delivery, $driver, [DeliveryStatus::PickedUp]);

            $delivery->update(['delivery_status' => DeliveryStatus::OnTheWay]);
            $delivery->order->update(['status' => OrderStatus::OnTheWay]);
            $this->history($delivery->order, OrderStatus::OnTheWay->value, $driver, 'Driver is on the way to you');

            return $delivery;
        });

        $this->notifier->send($delivery->order->customer_id, "Order {$delivery->order->order_number} is on the way",
            "{$driver->full_name} is heading to {$delivery->order->delivery_address}.", NotificationType::Delivery);
    }

    public function deliver(Delivery $delivery, User $driver): void
    {
        $delivery = DB::transaction(function () use ($delivery, $driver) {
            $delivery = $this->lockDelivery($delivery, $driver, [DeliveryStatus::PickedUp, DeliveryStatus::OnTheWay]);

            $delivery->update(['delivery_status' => DeliveryStatus::Delivered, 'delivered_at' => now()]);
            $delivery->order->update(['status' => OrderStatus::Delivered, 'delivered_at' => now()]);
            $this->history($delivery->order, OrderStatus::Delivered->value, $driver, 'Delivered by '.$driver->full_name);

            $stillBusy = Delivery::where('driver_id', $driver->id)->whereKeyNot($delivery->id)
                ->whereIn('delivery_status', ['accepted', 'picked_up', 'on_the_way'])->exists();
            if (! $stillBusy) {
                $driver->driverProfile?->update(['availability' => DriverAvailability::Available]);
            }

            return $delivery;
        });

        $order = $delivery->order;
        $this->notifier->send($order->customer_id, "Order {$order->order_number} delivered",
            'Enjoy! You can now rate the delivery.', NotificationType::Delivery);
        if ($order->merchant?->user_id) {
            $this->notifier->send($order->merchant->user_id, "Order {$order->order_number} delivered",
                "Delivered to the customer by {$driver->full_name}.", NotificationType::Order);
        }
    }

    /**
     * The driver could not complete the job (customer unreachable, wrong address,
     * accident…). The delivery is marked failed with the reason, the order is
     * cancelled, and the customer, the shop and the admins are told.
     */
    public function failDelivery(Delivery $delivery, User $driver, string $reason): void
    {
        $delivery = DB::transaction(function () use ($delivery, $driver, $reason) {
            $delivery = $this->lockDelivery($delivery, $driver, [DeliveryStatus::Accepted, DeliveryStatus::PickedUp, DeliveryStatus::OnTheWay]);

            $delivery->update(['delivery_status' => DeliveryStatus::Failed, 'failure_reason' => $reason]);
            $delivery->order->update([
                'status' => OrderStatus::Cancelled,
                'cancellation_reason' => 'Delivery failed: '.$reason,
                'cancelled_by' => $driver->id,
                'cancelled_at' => now(),
            ]);
            $this->history($delivery->order, 'delivery_failed', $driver, "{$driver->full_name} could not deliver: {$reason}");

            $stillBusy = Delivery::where('driver_id', $driver->id)->whereKeyNot($delivery->id)
                ->whereIn('delivery_status', ['accepted', 'picked_up', 'on_the_way'])->exists();
            if (! $stillBusy) {
                $driver->driverProfile?->update(['availability' => DriverAvailability::Available]);
            }

            return $delivery;
        });

        $order = $delivery->order;
        $this->notifier->send($order->customer_id, "Order {$order->order_number} could not be delivered",
            "The driver reported: {$reason}. Please contact support if you need help.", NotificationType::Delivery);
        if ($order->merchant?->user_id) {
            $this->notifier->send($order->merchant->user_id, "Delivery failed for {$order->order_number}",
                "Reason: {$reason}", NotificationType::Order);
        }
        foreach (User::role(UserRole::Admin)->where('status', UserStatus::Active->value)->pluck('id') as $adminId) {
            $this->notifier->send($adminId, "Delivery failed: {$order->order_number}",
                "{$driver->full_name}: {$reason}", NotificationType::Delivery);
        }
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    /** @param  list<OrderStatus>  $from */
    private function merchantStep(Order $order, User $merchant, array $from, OrderStatus $to, string $log, string $customerMessage): Order
    {
        $order = DB::transaction(function () use ($order, $merchant, $from, $to, $log) {
            $order = $this->lockOrder($order);
            $this->ensureMerchantOwns($order, $merchant);
            $this->ensureOrderIn($order, $from);

            $order->update(['status' => $to]);
            $this->history($order, $to->value, $merchant, $log);

            return $order;
        });

        $this->notifier->send($order->customer_id, "Order {$order->order_number}: {$to->englishLabel()}",
            $customerMessage, NotificationType::Order);

        return $order;
    }

    private function lockOrder(Order $order): Order
    {
        return Order::whereKey($order->id)->lockForUpdate()->with(['merchant', 'delivery'])->firstOrFail();
    }

    /** @param  list<DeliveryStatus>  $from */
    private function lockDelivery(Delivery $delivery, User $driver, array $from): Delivery
    {
        $delivery = Delivery::whereKey($delivery->id)->lockForUpdate()->with('order.merchant')->firstOrFail();

        if ($delivery->driver_id !== $driver->id) {
            $this->fail(__('This delivery is not assigned to you.'));
        }
        if (! in_array($delivery->delivery_status, $from, true)) {
            $this->fail(__('This delivery is already :status.', ['status' => $delivery->delivery_status->label()]));
        }
        if ($delivery->order->status === OrderStatus::Cancelled) {
            $this->fail(__('This order was cancelled.'));
        }

        return $delivery;
    }

    private function ensureMerchantOwns(Order $order, User $merchant): void
    {
        if (! $order->merchant || $order->merchant->user_id !== $merchant->id) {
            abort(404);
        }
    }

    /** @param  list<OrderStatus>  $allowed */
    private function ensureOrderIn(Order $order, array $allowed): void
    {
        if (! in_array($order->status, $allowed, true)) {
            $this->fail(__('Order :order is already :status.', ['order' => $order->order_number, 'status' => $order->status->label()]));
        }
    }

    private function ensureDriverCanTakeJob(User $driver): void
    {
        $profile = $driver->driverProfile;

        if ($driver->role !== UserRole::Driver || ! $driver->isActive() || ! $profile
            || $profile->verification_status !== ApprovalStatus::Approved) {
            $this->fail(__(':driver is not an approved, active driver.', ['driver' => $driver->full_name]));
        }
        if ($profile->availability !== DriverAvailability::Available) {
            $this->fail(__(':driver cannot take a new job now (:status).', ['driver' => $driver->full_name, 'status' => $profile->availability->label()]));
        }
        if (Delivery::where('driver_id', $driver->id)->whereIn('delivery_status', self::ACTIVE_DELIVERY)->exists()) {
            $this->fail(__(':driver already has a job in progress.', ['driver' => $driver->full_name]));
        }
    }

    private function history(Order $order, string $status, User $by, string $description): void
    {
        $order->statusHistory()->create(['status' => $status, 'changed_by' => $by->id, 'description' => $description]);
    }

    /** @throws ValidationException */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['workflow' => $message]);
    }
}
