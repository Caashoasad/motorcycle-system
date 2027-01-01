<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** In-app notifications for every role. Users only ever see their own. */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->appNotifications()
            ->latest('created_at')->latest('id')
            ->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function read(Request $request, AppNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $notification->update(['is_read' => true]);

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $count = $request->user()->appNotifications()->unread()->update(['is_read' => true]);

        return back()->with('status', $count ? __('All notifications marked as read.') : __('No unread notifications.'));
    }
}
