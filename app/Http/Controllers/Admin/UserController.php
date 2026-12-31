<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $like = '%'.addcslashes($filters['q'] ?? '', '%_\\').'%';

        $users = User::query()
            ->withCount('orders')
            ->when($filters['role'] ?? null, fn (Builder $b, $r) => $b->where('role', $r))
            ->when($filters['status'] ?? null, fn (Builder $b, $s) => $b->where('status', $s))
            ->when($filters['q'] ?? null, fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('full_name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like)))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $counts = User::selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');

        return view('admin.users.index', compact('users', 'counts', 'filters'));
    }

    /** Activate, deactivate or block an account. Blocked users are signed out on their next request. */
    public function updateStatus(Request $request, User $user, AdminActivityLogger $log): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(UserStatus::class)]]);

        if ($user->is($request->user())) {
            return back()->withErrors(['status' => __('You cannot change the status of your own account.')]);
        }

        $user->update(['status' => $data['status']]);
        $log->log($request->user(), 'user.status', "Set {$user->role->value} #{$user->id} {$user->full_name} to {$data['status']}");

        return back()->with('status', __(':name is now :status.', ['name' => $user->full_name, 'status' => mb_strtolower(UserStatus::from($data['status'])->label())]));
    }
}
