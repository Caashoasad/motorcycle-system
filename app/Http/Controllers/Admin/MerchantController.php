<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApprovalStatus;
use App\Enums\ShopType;
use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Services\AdminActivityLogger;
use App\Services\Notifier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MerchantController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(ApprovalStatus::class)],
            'type' => ['nullable', Rule::enum(ShopType::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $like = '%'.addcslashes($filters['q'] ?? '', '%_\\').'%';

        $merchants = Merchant::with('owner')
            ->withCount('products')
            ->when($filters['status'] ?? null, fn (Builder $b, $s) => $b->where('status', $s))
            ->when($filters['type'] ?? null, fn (Builder $b, $t) => $b->where('shop_type', $t))
            ->when($filters['q'] ?? null, fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('shop_name', 'like', $like)
                ->orWhere('address', 'like', $like)
                ->orWhereHas('owner', fn (Builder $u) => $u->where('full_name', 'like', $like)->orWhere('phone', 'like', $like))))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $counts = Merchant::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.merchants.index', compact('merchants', 'counts', 'filters'));
    }

    public function approve(Request $request, Merchant $merchant, AdminActivityLogger $log, Notifier $notifier): RedirectResponse
    {
        $merchant->update(['status' => ApprovalStatus::Approved]);

        $log->log($request->user(), 'merchant.approved', "Approved merchant #{$merchant->id} {$merchant->shop_name}");
        $notifier->send($merchant->user_id, "{$merchant->shop_name} is live!",
            'Your business has been approved and is now visible to customers. Add your products to start receiving orders.');

        return back()->with('status', __(':name is approved and visible to customers.', ['name' => $merchant->shop_name]));
    }

    public function reject(Request $request, Merchant $merchant, AdminActivityLogger $log, Notifier $notifier): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $merchant->update(['status' => ApprovalStatus::Rejected]);

        $reason = $data['reason'] ?? null;
        $log->log($request->user(), 'merchant.rejected', "Rejected merchant #{$merchant->id} {$merchant->shop_name}".($reason ? ": {$reason}" : ''));
        $notifier->send($merchant->user_id, 'Business application not approved',
            "{$merchant->shop_name} was not approved".($reason ? ": {$reason}" : '.').' Please contact support.');

        return back()->with('status', __(':name was rejected and hidden from customers.', ['name' => $merchant->shop_name]));
    }
}
