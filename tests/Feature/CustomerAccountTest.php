<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Review;
use App\Models\SupportMessage;
use App\Models\User;
use Database\Seeders\DeliveryFeeRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DeliveryFeeRuleSeeder::class);
        $this->customer = User::factory()->create(['phone' => '+252907654321']);
    }

    private function placeParcel(): Order
    {
        $this->actingAs($this->customer)->post('/customer/request/parcel_delivery', [
            'pickup_address' => 'Port', 'pickup_contact_name' => 'A', 'pickup_contact_phone' => '+252900000001',
            'pickup_district' => 'baalade',
            'address' => 'University', 'district' => 'bandar_qaasim', 'contact_name' => 'B', 'contact_phone' => '+252900000002', 'payment_method' => 'cash',
        ]);

        return Order::latest('id')->firstOrFail();
    }

    public function test_all_customer_pages_render(): void
    {
        $this->placeParcel();

        foreach (['/customer/dashboard', '/customer/profile', '/customer/addresses', '/notifications', '/support', '/customer/orders'] as $url) {
            $this->actingAs($this->customer)->get($url)->assertOk();
        }
    }

    public function test_profile_update_and_password_change(): void
    {
        $this->actingAs($this->customer)->put('/customer/profile', [
            'full_name' => 'Amina Y. Ali', 'phone' => '+252 90 111 2222', 'email' => 'Amina@Example.com',
        ])->assertSessionHasNoErrors();

        $fresh = $this->customer->fresh();
        $this->assertSame('+252901112222', $fresh->phone);
        $this->assertSame('amina@example.com', $fresh->email);

        $this->put('/customer/profile/password', ['current_password' => 'wrong', 'password' => 'User!1234', 'password_confirmation' => 'User!1234'])
            ->assertSessionHasErrorsIn('password', 'current_password');

        $this->put('/customer/profile/password', ['current_password' => 'password', 'password' => 'User!1234', 'password_confirmation' => 'User!1234'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('User!1234', $this->customer->fresh()->password));
    }

    public function test_phone_must_stay_unique(): void
    {
        User::factory()->create(['phone' => '+252903333333']);

        $this->actingAs($this->customer)->put('/customer/profile', ['full_name' => 'X', 'phone' => '+252903333333'])
            ->assertSessionHasErrors('phone');
    }

    public function test_address_book_keeps_one_default(): void
    {
        $this->actingAs($this->customer)->post('/customer/addresses', ['address_name' => 'Home', 'full_address' => 'Street 1', 'district' => 'bandar_qaasim']);
        $this->actingAs($this->customer)->post('/customer/addresses', ['address_name' => 'Office', 'full_address' => 'Street 2', 'district' => 'baalade', 'is_default' => '1']);

        $home = $this->customer->addresses()->where('address_name', 'Home')->first();
        $office = $this->customer->addresses()->where('address_name', 'Office')->first();
        $this->assertFalse($home->is_default);
        $this->assertTrue($office->is_default);

        $this->patch(route('customer.addresses.default', $home));
        $this->assertTrue($home->fresh()->is_default);
        $this->assertFalse($office->fresh()->is_default);

        // Deleting the default promotes another address.
        $this->delete(route('customer.addresses.destroy', $home));
        $this->assertTrue($office->fresh()->is_default);
    }

    public function test_cannot_edit_someone_elses_address(): void
    {
        $other = User::factory()->create()->addresses()->create(['full_address' => 'Theirs']);

        $this->actingAs($this->customer)->put(route('customer.addresses.update', $other), ['address_name' => 'Mine', 'full_address' => 'Mine'])
            ->assertNotFound();
        $this->delete(route('customer.addresses.destroy', $other))->assertNotFound();
    }

    public function test_customer_cancels_pending_order_only(): void
    {
        $order = $this->placeParcel();

        $this->actingAs($this->customer)->patch(route('customer.orders.cancel', $order), ['reason' => 'Changed my mind'])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame('cancelled', $order->status->value);
        $this->assertSame('Changed my mind', $order->cancellation_reason);
        $this->assertSame('cancelled', $order->delivery->delivery_status->value);
        $this->assertTrue($order->statusHistory()->where('status', 'cancelled')->exists());

        $this->patch(route('customer.orders.cancel', $order))->assertSessionHasErrors('cancel');
    }

    public function test_customer_can_cancel_only_within_the_time_limit(): void
    {
        config()->set('mdms.orders.cancel_minutes', 5);
        $this->freezeSecond();
        $order = $this->placeParcel();
        $page = route('customer.orders.show', $order);

        $this->travel(4)->minutes();
        $this->actingAs($this->customer)->get($page)->assertOk()->assertSee('data-seconds="60"', false);

        $this->travel(1)->minutes();
        $this->get($page)->assertOk()->assertDontSee('Yes, cancel this order');
        $this->patch(route('customer.orders.cancel', $order))->assertSessionHasErrors('cancel');
        $this->assertSame('pending', $order->fresh()->status->value);
    }

    public function test_review_only_after_delivery_and_once(): void
    {
        $merchant = Merchant::create(['user_id' => User::factory()->merchant()->create()->id, 'shop_name' => 'S', 'shop_type' => 'shop', 'address' => 'A', 'status' => 'approved']);
        $order = $this->placeParcel();
        $order->update(['merchant_id' => $merchant->id]);

        $this->actingAs($this->customer)->post(route('customer.orders.review', $order), ['merchant_rating' => 5])
            ->assertSessionHasErrors('review');

        $order->update(['status' => 'delivered']);

        $this->post(route('customer.orders.review', $order), ['merchant_rating' => 6])->assertSessionHasErrors('merchant_rating');
        $this->post(route('customer.orders.review', $order), ['merchant_rating' => 4, 'comment' => 'Quick!'])->assertSessionHasNoErrors();
        $this->post(route('customer.orders.review', $order), ['merchant_rating' => 1])->assertSessionHasErrors('review');

        $this->assertSame(1, Review::count());
        $this->assertSame(4, Review::first()->merchant_rating);
        $this->get(route('customer.orders.show', $order))->assertSee('Quick!');
    }

    public function test_cannot_act_on_someone_elses_order(): void
    {
        $order = $this->placeParcel();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->patch(route('customer.orders.cancel', $order))->assertNotFound();
        $this->assertSame('pending', $order->fresh()->status->value);
    }

    public function test_notifications_mark_read(): void
    {
        $this->placeParcel(); // creates an "Order placed" notification

        $this->assertSame(1, AppNotification::where('user_id', $this->customer->id)->where('is_read', false)->count());
        $this->actingAs($this->customer)->get('/notifications')->assertSee('placed');
        $this->patch('/notifications/read-all');
        $this->assertSame(0, AppNotification::where('user_id', $this->customer->id)->where('is_read', false)->count());

        $foreign = AppNotification::create(['user_id' => User::factory()->create()->id, 'title' => 'x', 'message' => 'y']);
        $this->patch(route('notifications.read', $foreign))->assertNotFound();
    }

    public function test_support_message_references_own_order(): void
    {
        $order = $this->placeParcel();

        $this->actingAs($this->customer)->post('/support', [
            'subject' => 'Late delivery', 'order_number' => $order->order_number, 'message' => 'Where is my parcel?',
        ])->assertSessionHasNoErrors();

        $msg = SupportMessage::firstOrFail();
        $this->assertSame("[{$order->order_number}] Late delivery", $msg->subject);
        $this->assertSame('open', $msg->status->value);
        $this->get('/support')->assertSee('Where is my parcel?');
    }
}
