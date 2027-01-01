<?php

namespace Tests\Feature;

use App\Enums\OrderType;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DeliveryFeeRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\Ordering\DeliveryFeeCalculator;
use Tests\TestCase;

class CustomerOrderingTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Merchant $restaurant;

    private Product $suqaar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DeliveryFeeRuleSeeder::class);
        config()->set('mdms.payments.mock_enabled', true);

        $this->customer = User::factory()->create(['full_name' => 'Amina Yusuf', 'phone' => '+252907654321']);

        $this->restaurant = Merchant::create([
            'user_id' => User::factory()->merchant()->create()->id,
            'shop_name' => 'Bosaso Grill', 'shop_type' => 'restaurant', 'status' => 'approved',
            'address' => 'Main Road, Bosaso', 'latitude' => 11.2842, 'longitude' => 49.1816,
        ]);
        $grill = Category::create(['category_name' => 'Grill']);
        $this->suqaar = Product::create([
            'merchant_id' => $this->restaurant->id, 'category_id' => $grill->id,
            'product_name' => 'Chicken Suqaar', 'price' => 4.50,
        ]);
        Product::create([
            'merchant_id' => $this->restaurant->id, 'category_id' => $grill->id,
            'product_name' => 'Hidden Dish', 'price' => 3, 'availability' => 'unavailable',
        ]);
    }

    private function checkoutPayload(array $overrides = []): array
    {
        return $overrides + [
            'address' => 'Hawlwadaag district, near the market',
            'district' => 'bandar_qaasim',
            'latitude' => '11.3022', 'longitude' => '49.1816', // ~2 km north of the restaurant
            'contact_name' => 'Amina Yusuf',
            'contact_phone' => '+252 90 765 4321',
            'payment_method' => 'golis',
            'notes' => 'Blue gate',
        ];
    }

    public function test_services_page_lists_services_and_merchants(): void
    {
        $this->actingAs($this->customer)->get('/customer/services')
            ->assertOk()
            ->assertSee('Food delivery')
            ->assertSee('Parcel delivery')
            ->assertSee('Bosaso Grill');
    }

    public function test_search_finds_merchants_by_product_and_services_by_keyword(): void
    {
        $this->actingAs($this->customer)->get('/customer/services?q=suqaar')
            ->assertOk()
            ->assertSee('Chicken Suqaar')
            ->assertSee('Bosaso Grill')
            ->assertDontSee('Hidden Dish');

        $this->actingAs($this->customer)->get('/customer/services?q=documents')
            ->assertSee('Parcel delivery')
            ->assertDontSee('Food delivery');
    }

    public function test_pending_merchants_are_hidden(): void
    {
        $this->restaurant->update(['status' => 'pending']);

        $this->actingAs($this->customer)->get('/customer/services')->assertDontSee('Bosaso Grill');
        $this->actingAs($this->customer)->get("/customer/merchants/{$this->restaurant->id}")->assertNotFound();
    }

    public function test_checkout_asks_for_address_and_phone(): void
    {
        $this->actingAs($this->customer)->post("/customer/cart/{$this->suqaar->id}", ['quantity' => 2]);

        $this->get('/customer/checkout')
            ->assertOk()
            ->assertSee('Delivery address')
            ->assertSee('Who should the driver call?')
            ->assertSee('first 4 km, then $0.80 for each additional kilometer')
            ->assertSee('+252907654321'); // phone prefilled from the account

        $this->post('/customer/checkout', $this->checkoutPayload(['address' => '', 'contact_phone' => '']))
            ->assertSessionHasErrors(['address', 'contact_phone']);

        $this->post('/customer/checkout', $this->checkoutPayload(['contact_phone' => '12ab']))
            ->assertSessionHasErrors('contact_phone');

        $this->assertSame(0, Order::count());
    }

    public function test_email_only_customer_gives_phone_at_checkout_and_it_is_remembered(): void
    {
        $buyer = User::factory()->create(['phone' => null, 'email' => 'buyer@example.com']);
        $this->actingAs($buyer)->post("/customer/cart/{$this->suqaar->id}", ['quantity' => 1]);

        $this->post('/customer/checkout', $this->checkoutPayload(['contact_phone' => '']))
            ->assertSessionHasErrors('contact_phone');

        $this->post('/customer/checkout', $this->checkoutPayload(['contact_phone' => '+252 90 888 7777']))
            ->assertRedirect(route('customer.checkout.payment'))
            ->assertSessionHasNoErrors();

        $this->assertSame(0, Order::count());

        $this->get(route('customer.checkout.payment'))->assertOk();
        $this->post(route('customer.checkout.test-payment'))->assertRedirect();

        $this->assertSame('+252908887777', Order::firstOrFail()->delivery_contact_phone);
        $this->assertSame('+252908887777', $buyer->fresh()->phone);
    }

    public function test_customer_home_is_a_storefront(): void
    {
        $this->actingAs($this->customer)->get('/customer/dashboard')
            ->assertOk()
            ->assertSee('What can we bring you today?')
            ->assertSee('Bosaso Grill')
            ->assertSee('How ordering works')
            ->assertSee('store-tabbar', false)
            ->assertDontSee('dash-sidebar', false);
    }

    public function test_customer_places_food_order_with_address_and_phone(): void
    {
        $this->actingAs($this->customer)->post("/customer/cart/{$this->suqaar->id}", ['quantity' => 2]);

        $this->post('/customer/checkout', $this->checkoutPayload(['save_address' => '1', 'address_name' => 'Home']))
            ->assertRedirect(route('customer.checkout.payment'));

        $this->assertSame(0, Order::count());
        $this->assertSame(0, AppNotification::where('user_id', $this->restaurant->user_id)->count());
        $this->assertSame(2, app(\App\Services\Ordering\Cart::class)->count());

        $this->get(route('customer.checkout.payment'))
            ->assertOk()
            ->assertSee('Golis test mode')
            ->assertSee('$10.50');

        $response = $this->post(route('customer.checkout.test-payment'));

        $order = Order::with(['items', 'delivery', 'payments', 'statusHistory'])->firstOrFail();
        $response->assertRedirect(route('customer.orders.show', $order));

        $this->assertSame('food_order', $order->order_type->value);
        $this->assertSame('Hawlwadaag district, near the market', $order->delivery_address);
        $this->assertSame('+252907654321', $order->delivery_contact_phone);
        $this->assertSame('Bosaso Grill', $order->pickup_contact_name);

        // Food deliveries up to 4 km use the $1 base fee.
        $this->assertSame('9.00', $order->subtotal);
        $this->assertSame('2.00', $order->delivery->distance_km);
        $this->assertSame('1.50', $order->delivery_fee);
        $this->assertSame('10.50', $order->total_amount);
        $this->assertSame('0.08', $order->platform_fee);
        $this->assertSame('0.10', $order->merchant_commission);
        $this->assertSame('1.42', $order->driver_earnings);

        $this->assertSame('Chicken Suqaar', $order->items->first()->product_name);
        $this->assertSame('paid', $order->payments->first()->payment_status->value);
        $this->assertSame('golis', $order->payments->first()->payment_method->value);
        $this->assertNotNull($order->payments->first()->paid_at);
        $this->assertSame('TEST-', substr($order->payments->first()->transaction_reference, 0, 5));
        $this->assertSame('pending', $order->statusHistory->first()->status);

        $this->assertSame('Home', $this->customer->addresses()->first()->address_name);
        $this->assertSame(1, AppNotification::where('user_id', $this->restaurant->user_id)->count());
        $this->assertSame(0, app(\App\Services\Ordering\Cart::class)->count());

        $this->get(route('customer.orders.show', $order))->assertOk()->assertSee($order->order_number)->assertSee('Blue gate');
    }

    public function test_saved_address_can_be_reused(): void
    {
        $saved = $this->customer->addresses()->create(['address_name' => 'Office', 'full_address' => 'Office Street 5']);
        $this->actingAs($this->customer)->post("/customer/cart/{$this->suqaar->id}");

        $this->post('/customer/checkout', $this->checkoutPayload(['address_id' => $saved->id, 'address' => '', 'latitude' => '', 'longitude' => '']))
            ->assertRedirect(route('customer.checkout.payment'));
        $this->get(route('customer.checkout.payment'))->assertOk();
        $this->post(route('customer.checkout.test-payment'))->assertRedirect();

        $this->assertSame('Office Street 5', Order::firstOrFail()->delivery_address);
    }

    public function test_checkout_rejects_non_golis_payment_in_mock_mode(): void
    {
        $this->actingAs($this->customer)->post("/customer/cart/{$this->suqaar->id}");

        $this->post('/customer/checkout', $this->checkoutPayload(['payment_method' => 'cash']))
            ->assertSessionHasErrors('payment_method');

        $this->assertSame(0, Order::count());
        $this->assertSame(0, AppNotification::where('user_id', $this->restaurant->user_id)->count());
    }

    public function test_checkout_cannot_simulate_payment_when_mock_mode_is_disabled(): void
    {
        config()->set('mdms.payments.mock_enabled', false);
        $this->actingAs($this->customer)->post("/customer/cart/{$this->suqaar->id}");

        $this->post('/customer/checkout', $this->checkoutPayload())
            ->assertSessionHasErrors('payment_method');

        $this->get(route('customer.checkout.payment'))->assertNotFound();
        $this->assertSame(0, Order::count());
    }

    public function test_payment_must_be_reconfirmed_when_the_order_total_changes(): void
    {
        $this->actingAs($this->customer)->post("/customer/cart/{$this->suqaar->id}", ['quantity' => 2]);
        $this->post('/customer/checkout', $this->checkoutPayload())
            ->assertRedirect(route('customer.checkout.payment'));
        $this->get(route('customer.checkout.payment'))->assertSee('$10.50');

        $this->suqaar->update(['price' => 5.00]);

        $this->post(route('customer.checkout.test-payment'))
            ->assertRedirect(route('customer.checkout.payment'))
            ->assertSessionHas('status');

        $this->assertSame(0, Order::count());
        $this->assertSame(0, AppNotification::where('user_id', $this->restaurant->user_id)->count());

        $this->get(route('customer.checkout.payment'))->assertSee('$11.50');
        $this->post(route('customer.checkout.test-payment'))->assertRedirect();

        $this->assertSame('11.50', Order::firstOrFail()->total_amount);
    }

    public function test_food_delivery_fee_is_one_fifty_through_four_kilometers_then_eighty_cents_per_kilometer(): void
    {
        $fees = app(DeliveryFeeCalculator::class);
        $fourKilometersLatitude = 0.035972;
        $fiveKilometersLatitude = 0.044966;

        $fourKmQuote = $fees->quote(OrderType::FoodOrder, 0, 0, $fourKilometersLatitude, 0);
        $fiveKmQuote = $fees->quote(OrderType::FoodOrder, 0, 0, $fiveKilometersLatitude, 0);

        $this->assertSame(1.5, $fourKmQuote['fee']);
        $this->assertSame(4.0, $fourKmQuote['distance_km']);
        $this->assertSame(2.3, $fiveKmQuote['fee']);
        $this->assertSame(5.0, $fiveKmQuote['distance_km']);
    }

    public function test_checkout_rejects_addresses_beyond_the_delivery_radius(): void
    {
        $this->actingAs($this->customer)->post("/customer/cart/{$this->suqaar->id}");

        $response = $this->from('/customer/checkout')->followingRedirects()->post('/customer/checkout', $this->checkoutPayload([
            'latitude' => '60',
            'longitude' => '49.1816',
        ]));

        $response->assertOk()->assertSee('Delivery is available only within 25 km');
        $this->assertSame(0, Order::count());
        $this->assertSame(0, AppNotification::where('user_id', $this->restaurant->user_id)->count());
    }

    public function test_cannot_use_another_customers_saved_address(): void
    {
        $other = User::factory()->create()->addresses()->create(['full_address' => 'Not yours']);
        $this->actingAs($this->customer)->post("/customer/cart/{$this->suqaar->id}");

        $this->post('/customer/checkout', $this->checkoutPayload(['address_id' => $other->id]))
            ->assertSessionHasErrors('address_id');
    }

    public function test_unavailable_products_cannot_be_added(): void
    {
        $hidden = Product::where('product_name', 'Hidden Dish')->firstOrFail();

        $this->actingAs($this->customer)->post("/customer/cart/{$hidden->id}")->assertNotFound();
    }

    public function test_parcel_request_asks_pickup_and_dropoff_phones(): void
    {
        $this->actingAs($this->customer)->get('/customer/request/parcel_delivery')
            ->assertOk()->assertSee('Sender phone')->assertSee('Who should the driver call?');

        $this->post('/customer/request/parcel_delivery', [
            'pickup_address' => 'Bosaso port gate 2',
            'pickup_district' => 'baalade',
            'pickup_contact_name' => 'Amina Yusuf',
            'pickup_contact_phone' => '+252907654321',
            'address' => 'Bosaso University',
            'district' => 'bandar_qaasim',
            'contact_name' => 'Farah Ali',
            'contact_phone' => '+252 90 555 1234',
            'payment_method' => 'cash',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('parcel_delivery', $order->order_type->value);
        $this->assertNull($order->merchant_id);
        $this->assertSame('+252905551234', $order->delivery_contact_phone);
        $this->assertSame('1.50', $order->delivery_fee); // no coordinates → base/min fee
        $this->assertSame('1.50', $order->total_amount);
    }

    public function test_product_page_shows_the_product_and_only_other_items_for_sale(): void
    {
        $this->suqaar->update(['description' => 'With rice and salad']);
        Product::create(['merchant_id' => $this->restaurant->id, 'category_id' => $this->suqaar->category_id, 'product_name' => 'Fish Plate', 'price' => 6]);

        $this->actingAs($this->customer)->get(route('customer.products.show', $this->suqaar))
            ->assertOk()
            ->assertSee('With rice and salad')
            ->assertSee('Buy now')
            ->assertSee('Fish Plate')
            ->assertDontSee('Hidden Dish');
    }

    public function test_product_page_hides_buying_when_unavailable_and_is_missing_for_unapproved_shops(): void
    {
        $url = route('customer.products.show', $this->suqaar);
        $this->suqaar->update(['availability' => 'unavailable']);
        $this->actingAs($this->customer)->get($url)->assertOk()->assertSee('Not for sale right now')->assertDontSee('Buy now');

        $this->restaurant->update(['status' => 'rejected']);
        $this->get($url)->assertNotFound();
    }

    public function test_buy_now_adds_the_quantity_and_goes_to_checkout(): void
    {
        $this->actingAs($this->customer)
            ->post(route('customer.cart.add', $this->suqaar), ['quantity' => 3, 'buy_now' => '1'])
            ->assertRedirect(route('customer.checkout'));

        $this->assertSame([$this->suqaar->id => 3], app(\App\Services\Ordering\Cart::class)->quantities());
    }

    private function pastOrder(User $customer): Order
    {
        $order = Order::create([
            'order_number' => 'MD-PAST-1', 'customer_id' => $customer->id, 'merchant_id' => $this->restaurant->id,
            'order_type' => 'food_order', 'status' => 'delivered', 'pickup_address' => 'Main Road',
            'delivery_address' => 'Near the market', 'subtotal' => 12, 'delivery_fee' => 1.5, 'total_amount' => 13.5,
        ]);
        $order->items()->create(['product_id' => $this->suqaar->id, 'product_name' => 'Chicken Suqaar', 'quantity' => 3, 'unit_price' => 4, 'subtotal' => 12]);

        return $order;
    }

    public function test_order_page_shows_what_was_bought_at_the_price_paid(): void
    {
        $this->suqaar->update(['image' => 'products/suqaar.webp', 'description' => 'With rice and salad']);
        $order = $this->pastOrder($this->customer);

        $this->actingAs($this->customer)->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('products/suqaar.webp')
            ->assertSee('With rice and salad')
            ->assertSee('$4.00 × 3')
            ->assertSee('$13.50');
    }

    public function test_order_page_still_works_after_the_product_is_archived(): void
    {
        $order = $this->pastOrder($this->customer);
        $this->suqaar->delete();

        $this->actingAs($this->customer)->get(route('customer.orders.show', $order))
            ->assertOk()->assertSee('Chicken Suqaar')->assertSee('Not for sale right now');
    }

    public function test_ordering_again_fills_the_cart_with_items_still_for_sale(): void
    {
        $order = $this->pastOrder($this->customer);
        $archived = Product::create(['merchant_id' => $this->restaurant->id, 'product_name' => 'Old Dish', 'price' => 2, 'category_id' => $this->suqaar->category_id]);
        $order->items()->create(['product_id' => $archived->id, 'product_name' => 'Old Dish', 'quantity' => 1, 'unit_price' => 2, 'subtotal' => 2]);
        $archived->delete();

        $this->actingAs($this->customer)->post(route('customer.orders.reorder', $order))
            ->assertRedirect(route('customer.checkout'))
            ->assertSessionHas('status', 'Some items are no longer for sale. The rest are in your cart.');

        $this->assertSame([$this->suqaar->id => 3], app(\App\Services\Ordering\Cart::class)->quantities());
    }

    public function test_ordering_again_is_refused_when_nothing_is_for_sale_or_the_order_is_not_yours(): void
    {
        $order = $this->pastOrder($this->customer);

        $this->actingAs(User::factory()->create())->post(route('customer.orders.reorder', $order))->assertNotFound();

        $this->suqaar->update(['availability' => 'unavailable']);
        $this->actingAs($this->customer)->post(route('customer.orders.reorder', $order))->assertSessionHasErrors('reorder');
        $this->assertTrue(app(\App\Services\Ordering\Cart::class)->isEmpty());
    }

    public function test_chosen_size_and_color_follow_the_item_from_cart_to_order(): void
    {
        $this->suqaar->update(['sizes' => ['M', 'L'], 'colors' => ['Black']]);
        $add = route('customer.cart.add', $this->suqaar);

        $this->actingAs($this->customer)->post($add)->assertSessionHasErrors(['size', 'color']);
        $this->post($add, ['size' => 'XXL', 'color' => 'Black'])->assertSessionHasErrors('size');

        $this->post($add, ['size' => 'M', 'color' => 'Black', 'quantity' => 2])->assertSessionHasNoErrors();
        $this->post($add, ['size' => 'L', 'color' => 'Black']);
        $this->post($add, ['size' => 'L', 'color' => 'Black']);

        $cart = app(\App\Services\Ordering\Cart::class);
        $this->assertSame([2, 2], array_values($cart->quantities()));
        $this->patch(route('customer.cart.update', $cart->lines()[1]['key']), ['quantity' => 1]);

        $this->post('/customer/checkout', $this->checkoutPayload())->assertSessionHasNoErrors();
        $this->get(route('customer.checkout.payment'))->assertOk()->assertSee('Size: L, Color: Black');
        $this->post(route('customer.checkout.test-payment'))->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame([['M', 'Black', 2], ['L', 'Black', 1]], $order->items->map(fn ($item) => [$item->size, $item->color, $item->quantity])->all());
        $this->get(route('customer.orders.show', $order))->assertOk()->assertSee('Size: M, Color: Black');
        $this->actingAs($this->restaurant->owner)->get(route('merchant.orders.index'))->assertOk()->assertSee('Size: L, Color: Black');

        // Size L is no longer sold, so only M comes back when ordering again.
        $this->suqaar->update(['sizes' => ['M']]);
        $this->actingAs($this->customer)->post(route('customer.orders.reorder', $order))
            ->assertSessionHas('status', 'Some items are no longer for sale. The rest are in your cart.');
        $this->assertSame(['M'], $cart->lines()->pluck('size')->all());
    }

    public function test_customers_cannot_buy_more_than_is_left(): void
    {
        $this->suqaar->update(['sizes' => ['M', 'L']]);
        $this->suqaar->stocks()->createMany([['size' => 'M', 'quantity' => 3], ['size' => 'L', 'quantity' => 0]]);
        $add = route('customer.cart.add', $this->suqaar);
        $cart = app(\App\Services\Ordering\Cart::class);

        $this->actingAs($this->customer)->post($add, ['size' => 'L'])->assertSessionHasErrors('workflow');
        $this->post($add, ['size' => 'M', 'quantity' => 2])->assertSessionHasNoErrors();
        $this->post($add, ['size' => 'M', 'quantity' => 2])->assertSessionHasErrors('workflow');
        $this->assertSame(2, $cart->count());

        // Someone else buys two first, so the cart goes down to what is left.
        $this->suqaar->stocks()->where('size', 'M')->update(['quantity' => 1]);
        $this->assertSame([1], $cart->lines()->pluck('quantity')->all());

        $this->suqaar->stocks()->update(['quantity' => 0]);
        $this->assertTrue($cart->lines()->isEmpty());
        $this->get(route('customer.products.show', $this->suqaar))->assertOk()->assertSee('Sold out')->assertDontSee('id="buy-form"', false);
    }

    public function test_stock_goes_down_with_an_order_and_back_up_once_when_cancelled(): void
    {
        $this->suqaar->stocks()->create(['quantity' => 5]);
        $left = fn () => $this->suqaar->stocks()->value('quantity');

        $this->actingAs($this->customer)->post(route('customer.cart.add', $this->suqaar), ['quantity' => 2]);
        $this->post('/customer/checkout', $this->checkoutPayload());
        $this->get(route('customer.checkout.payment'))->assertOk();
        $this->assertSame(5, $left());
        $this->post(route('customer.checkout.test-payment'))->assertSessionHasNoErrors();
        $this->assertSame(3, $left());

        $order = Order::firstOrFail();
        $this->patch(route('customer.orders.cancel', $order))->assertSessionHasNoErrors();
        $this->patch(route('customer.orders.cancel', $order))->assertSessionHasErrors('cancel');
        $this->assertSame(5, $left());
    }

    public function test_an_order_is_refused_when_the_last_item_sells_during_payment(): void
    {
        $this->suqaar->stocks()->create(['quantity' => 1]);
        $line = ['key' => $this->suqaar->id, 'product' => $this->suqaar, 'size' => null, 'color' => null, 'quantity' => 1];
        $stock = app(\App\Services\Ordering\StockKeeper::class);

        $this->assertSame([$this->suqaar->id], $stock->take(collect([$line])));
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $stock->take(collect([$line]));
    }

    public function test_cart_drops_a_size_the_shop_stopped_selling(): void
    {
        $this->suqaar->update(['sizes' => ['M', 'L']]);
        $this->actingAs($this->customer)->post(route('customer.cart.add', $this->suqaar), ['size' => 'L']);
        $this->suqaar->update(['sizes' => ['M']]);

        $cart = app(\App\Services\Ordering\Cart::class);
        $this->assertTrue($cart->lines()->isEmpty());
        $this->assertTrue($cart->isEmpty());
    }

    public function test_customer_cannot_view_someone_elses_order(): void
    {
        $this->actingAs($this->customer)->post('/customer/request/personal_pickup', [
            'pickup_address' => 'A', 'pickup_contact_name' => 'A', 'pickup_contact_phone' => '+252900000001',
            'pickup_district' => 'baalade',
            'address' => 'B', 'district' => 'bandar_qaasim', 'contact_name' => 'B', 'contact_phone' => '+252900000002', 'payment_method' => 'cash',
        ]);
        $order = Order::firstOrFail();

        $this->actingAs(User::factory()->create())->get(route('customer.orders.show', $order))->assertNotFound();
    }

    public function test_other_roles_cannot_order(): void
    {
        $this->actingAs(User::factory()->driver()->create())->get('/customer/services')->assertForbidden();
    }
}
