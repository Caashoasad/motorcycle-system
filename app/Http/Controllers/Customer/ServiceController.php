<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderType;
use App\Enums\ShopType;
use App\Http\Controllers\Controller;
use App\Models\DeliveryFeeRule;
use App\Models\Merchant;
use App\Models\Product;
use App\Services\Ordering\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Browse and search everything a customer can order. */
class ServiceController extends Controller
{
    /** The four services, with words customers might search for. */
    public const SERVICES = [
        'food_order' => [
            'icon' => 'bi-egg-fried', 'title' => 'Food delivery',
            'text' => 'Meals from Bosaso restaurants, delivered hot.',
            'keywords' => 'food restaurant meal lunch dinner breakfast eat hungry rice pasta suqaar grill',
            'cta' => 'Browse restaurants', 'target' => ['type' => 'restaurant'],
        ],
        'shopping_order' => [
            'icon' => 'bi-basket2', 'title' => 'Shopping',
            'text' => 'Groceries and everyday items from local shops.',
            'keywords' => 'shop shopping grocery groceries supermarket store market buy items pharmacy',
            'cta' => 'Browse shops', 'target' => ['type' => 'shop'],
        ],
        'parcel_delivery' => [
            'icon' => 'bi-box-seam', 'title' => 'Parcel delivery',
            'text' => 'Send packages and documents across the city.',
            'keywords' => 'parcel package send courier document documents letter delivery errand item',
            'cta' => 'Send a parcel', 'route' => 'parcel_delivery',
        ],
        'personal_pickup' => [
            'icon' => 'bi-person-walking', 'title' => 'Personal pickup',
            'text' => 'A motorcycle ride from one place to another.',
            'keywords' => 'pickup ride lift transport taxi bike motorcycle person travel',
            'cta' => 'Request a pickup', 'route' => 'personal_pickup',
        ],
    ];

    public function index(Request $request): View
    {
        $q = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $type = in_array($request->query('type'), ShopType::values(), true) ? $request->query('type') : null;

        $services = collect(self::SERVICES)
            ->map(function (array $s, string $key) {
                $rule = DeliveryFeeRule::currentFor(OrderType::from($key));

                return $s + ['key' => $key, 'from' => $rule ? $rule->feeFor(0) : null];
            })
            ->when($q !== '', fn ($c) => $c->filter(fn ($s) => Str::contains(
                Str::lower($s['title'].' '.$s['text'].' '.$s['keywords']),
                collect(preg_split('/\s+/', Str::lower($q)))->filter()->all(),
            )));

        $like = '%'.addcslashes($q, '%_\\').'%';

        $merchants = Merchant::approved()
            ->when($type, fn (Builder $b) => $b->where('shop_type', $type))
            ->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('shop_name', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('address', 'like', $like)
                ->orWhereHas('products', fn (Builder $p) => $p->orderable()
                    ->where(fn (Builder $pp) => $pp->where('product_name', 'like', $like)->orWhere('description', 'like', $like)))))
            ->withCount(['products' => fn (Builder $p) => $p->orderable()])
            ->orderBy('shop_name')
            ->paginate(12)
            ->withQueryString();

        $products = $q === '' ? collect() : Product::orderable()
            ->with(['merchant:id,shop_name,shop_type', 'category:id,category_name'])
            ->whereHas('merchant', fn (Builder $m) => $m->approved()->when($type, fn (Builder $b) => $b->where('shop_type', $type)))
            ->where(fn (Builder $w) => $w->where('product_name', 'like', $like)->orWhere('description', 'like', $like))
            ->orderBy('product_name')
            ->limit(12)
            ->get();

        return view('customer.services', compact('q', 'type', 'services', 'merchants', 'products'));
    }

    public function merchant(Request $request, Merchant $merchant, Cart $cart): View
    {
        abort_unless($merchant->status->value === 'approved', 404);

        $q = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $like = '%'.addcslashes($q, '%_\\').'%';

        $products = $merchant->products()
            ->orderable()
            ->with('category:id,category_name')
            ->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('product_name', 'like', $like)->orWhere('description', 'like', $like)))
            ->orderBy('product_name')
            ->get()
            ->groupBy(fn (Product $p) => $p->category?->category_name ?? 'Other');

        return view('customer.merchant', [
            'merchant' => $merchant,
            'products' => $products,
            'q' => $q,
            'cartLines' => $cart->merchantId() === $merchant->id ? $cart->lines() : collect(),
            'otherCart' => $cart->merchantId() !== null && $cart->merchantId() !== $merchant->id ? $cart->merchant() : null,
        ]);
    }
}
