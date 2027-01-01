<?php

namespace Database\Seeders;

use App\Enums\OrderType;
use App\Enums\SupportStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\DeliveryFeeRule;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\Delivery\DeliveryWorkflow;
use App\Services\Ordering\Cart;
use App\Services\Ordering\OrderPlacer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Optional sample data for demos and training: php artisan db:seed --class=DemoSeeder
 * Orders go through the real ordering and delivery services, so totals, statuses,
 * history and notifications are what the app itself would have produced.
 * Not part of DatabaseSeeder, and refuses to run in production.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo@2026';

    private const HISTORY_DAYS = 13;

    private const DROPOFFS = [
        ['Near Bosaso General Hospital', 'bandar_qaasim', 11.2801, 49.1790],
        ['Behind the central market', 'baalade', 11.2875, 49.1862],
        ['Airport road, second gate', 'burcad', 11.2768, 49.1701],
        ['Opposite the university', 'biyo_kulule', 11.2723, 49.1885],
    ];

    /** Photos from public/img/site for the sample products. */
    private const PHOTOS = [
        'Grilled fish' => 'fish', 'Fried chicken' => 'chicken', 'Beef skewers' => 'skewers', 'Fresh orange juice' => 'juice',
        'Leather shoes' => 'dress-shoes', 'Coconut oil' => 'coconut-oil', 'Face cream' => 'cream', 'Shampoo' => 'shampoo',
    ];

    private User $admin;

    public function __construct(
        private readonly OrderPlacer $placer,
        private readonly DeliveryWorkflow $workflow,
        private readonly Cart $cart,
    ) {}

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder creates accounts with a public password and must not run in production.');
        }
        if (User::where('email', 'customer@demo.test')->exists()) {
            $this->command?->info('Demo data already exists, skipped.');

            return;
        }

        $now = Carbon::now();

        try {
            // On a fresh database the default prices must already exist when the sample history starts.
            Carbon::setTestNow($now->copy()->subDays(self::HISTORY_DAYS + 1));
            $this->call([DeliveryFeeRuleSeeder::class, AdminUserSeeder::class]);

            DB::transaction(fn () => $this->seedDemo($now));
        } finally {
            Carbon::setTestNow();
        }

        $this->command?->warn('Demo accounts: customer@demo.test, driver@demo.test, merchant@demo.test. Password: '.self::PASSWORD);
    }

    private function seedDemo(Carbon $now): void
    {
        $this->admin = User::role(UserRole::Admin)->firstOrFail();
        $customers = [
            $this->user('Demo Customer', 'customer@demo.test', '+252907100001', UserRole::Customer),
            $this->user('Demo Customer Two', 'customer2@demo.test', '+252907100002', UserRole::Customer),
        ];
        $drivers = [
            $this->driver('Demo Driver', 'driver@demo.test', 1),
            $this->driver('Demo Driver Two', 'driver2@demo.test', 2),
        ];
        $this->driver('Demo Driver Applicant', 'driver3@demo.test', 3, 'pending');

        $shops = [
            $this->shop('Demo Restaurant', 'merchant@demo.test', 1, 'restaurant', 'bandar_qaasim', [11.2842, 49.1816], 'Meals', [
                'Grilled fish' => 7.00, 'Fried chicken' => 4.50, 'Beef skewers' => 6.50, 'Fresh orange juice' => 1.50,
            ]),
            $this->shop('Demo Mini Market', 'merchant2@demo.test', 2, 'shop', 'baalade', [11.2869, 49.1840], 'Fashion and beauty', [
                'Leather shoes' => 25.00, 'Coconut oil' => 6.20, 'Face cream' => 8.50, 'Shampoo' => 4.40,
            ]),
        ];

        // Finished work over the past days. It cannot start before the current prices took effect.
        $pricedSince = Carbon::parse(DeliveryFeeRule::query()->where('effective_from', '<=', $now)->max('effective_from'));
        $days = min(self::HISTORY_DAYS, (int) $pricedSince->diffInDays($now));

        for ($day = $days; $day >= 1; $day--) {
            for ($n = 0; $n <= $day % 3; $n++) {
                Carbon::setTestNow($now->copy()->subDays($day)->addMinutes($n * 50));
                $customer = $customers[($day + $n) % 2];
                $order = $n === 2
                    ? $this->placeParcel($customer, $day)
                    : $this->placeShopOrder($customer, $shops[($day + $n) % 2], $day);
                $this->advance($order, $drivers[$n % 2], 'delivered');

                Review::create([
                    'order_id' => $order->id, 'customer_id' => $customer->id, 'driver_id' => $drivers[$n % 2]->id,
                    'merchant_id' => $order->merchant_id, 'driver_rating' => 4 + $day % 2,
                    'merchant_rating' => $order->merchant_id ? 5 - $day % 2 : null,
                ]);
            }
        }

        // One order at each stage of today's queue.
        foreach ([['on_the_way', 0], ['ready', 0], ['preparing', 1], ['pending', 0]] as $i => [$stage, $shop]) {
            Carbon::setTestNow($now->copy()->subMinutes(80 - $i * 20));
            $this->advance($this->placeShopOrder($customers[$i % 2], $shops[$shop], $i), $drivers[0], $stage);
        }
        Carbon::setTestNow($now->copy()->subMinutes(5));
        $this->placeParcel($customers[0], 1);

        $customers[0]->supportMessages()->create([
            'subject' => 'Change my delivery address', 'status' => SupportStatus::Open,
            'message' => 'Hello, I moved to a new house. How can I change the address on my next order?',
        ]);
    }

    private function user(string $name, string $email, string $phone, UserRole $role): User
    {
        return User::create([
            'full_name' => $name, 'email' => $email, 'phone' => $phone, 'role' => $role,
            'status' => UserStatus::Active, 'password' => self::PASSWORD, // hashed by the model cast
        ]);
    }

    private function driver(string $name, string $email, int $number, string $verification = 'approved'): User
    {
        $driver = $this->user($name, $email, "+25290720000{$number}", UserRole::Driver);
        $driver->driverProfile()->create([
            'license_number' => "DEMO-L{$number}", 'motorcycle_plate' => "DEMO-{$number}", 'motorcycle_model' => 'Bajaj Boxer 150',
            'availability' => $verification === 'approved' ? 'available' : 'offline', 'verification_status' => $verification,
        ]);

        return $driver;
    }

    /**
     * @param  array{0: float, 1: float}  $coordinates
     * @param  array<string, float>  $products  name => price
     */
    private function shop(string $name, string $email, int $number, string $type, string $district, array $coordinates, string $category, array $products): Merchant
    {
        $shop = $this->user("{$name} Owner", $email, "+25290730000{$number}", UserRole::Merchant)->merchant()->create([
            'shop_name' => $name, 'shop_type' => $type, 'description' => 'Sample shop for demonstrations.',
            'address' => 'Main road, Bosaso', 'district' => $district,
            'latitude' => $coordinates[0], 'longitude' => $coordinates[1], 'status' => 'approved',
        ]);
        $categoryId = Category::firstOrCreate(['category_name' => $category])->id;
        foreach ($products as $product => $price) {
            $photo = 'products/demo-'.self::PHOTOS[$product].'.webp';
            Storage::disk('public')->put($photo, File::get(public_path('img/site/'.self::PHOTOS[$product].'.webp')));
            $shop->products()->create(['category_id' => $categoryId, 'product_name' => $product, 'price' => $price, 'image' => $photo]);
        }

        return $shop;
    }

    private function placeShopOrder(User $customer, Merchant $shop, int $seed): Order
    {
        $products = $shop->products()->orderBy('id')->get();
        $this->cart->clear();
        $this->cart->add($products[$seed % 4], 1 + $seed % 3);
        $this->cart->add($products[($seed + 1) % 4]);

        return $this->placer->placeMerchantOrderAfterPayment($customer, $this->cart,
            $this->dropoff($customer, $seed) + ['payment_method' => 'golis'], 'DEMO-'.Str::upper(Str::random(8)));
    }

    private function placeParcel(User $customer, int $seed): Order
    {
        return $this->placer->placeDeliveryRequest($customer, OrderType::ParcelDelivery, $this->dropoff($customer, $seed) + [
            'pickup_address' => 'Bosaso port, main gate', 'pickup_district' => 'bandar_qaasim',
            'pickup_latitude' => 11.2895, 'pickup_longitude' => 49.1798,
            'pickup_contact_name' => $customer->full_name, 'pickup_contact_phone' => $customer->phone,
            'payment_method' => 'cash',
        ]);
    }

    /** @return array<string, mixed> */
    private function dropoff(User $customer, int $seed): array
    {
        [$address, $district, $latitude, $longitude] = self::DROPOFFS[$seed % count(self::DROPOFFS)];

        return [
            'address' => $address, 'district' => $district, 'latitude' => $latitude, 'longitude' => $longitude,
            'contact_name' => $customer->full_name, 'contact_phone' => $customer->phone, 'notes' => null,
        ];
    }

    /** Walks an order through the real workflow, a few minutes per step, until it reaches $stage. */
    private function advance(Order $order, User $driver, string $stage): void
    {
        $owner = $order->merchant?->owner;
        $delivery = fn () => $order->delivery()->firstOrFail();
        $steps = $owner ? [
            'confirmed' => fn () => $this->workflow->merchantConfirm($order, $owner),
            'preparing' => fn () => $this->workflow->merchantPreparing($order, $owner),
            'ready' => fn () => $this->workflow->merchantReady($order, $owner),
        ] : [];
        $steps += [
            'assigned' => fn () => $this->workflow->assign($order->fresh(), $driver->fresh(), $this->admin),
            'accepted' => fn () => $this->workflow->accept($delivery(), $driver->fresh()),
            'picked_up' => fn () => $this->workflow->pickUp($delivery(), $driver->fresh()),
            'on_the_way' => fn () => $this->workflow->onTheWay($delivery(), $driver->fresh()),
            'delivered' => fn () => $this->workflow->deliver($delivery(), $driver->fresh()),
        ];

        if ($stage === 'pending') {
            return;
        }
        foreach ($steps as $name => $step) {
            Carbon::setTestNow(Carbon::now()->addMinutes(4));
            $step();
            if ($name === $stage) {
                return;
            }
        }
    }
}
