<?php

namespace App\Http\Controllers;

use App\Enums\SupportStatus;
use App\Models\SupportMessage;
use App\Services\Notifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Customers, drivers and merchants contact the admin team; replies appear here. */
class SupportController extends Controller
{
    public function index(Request $request): View
    {
        $messages = $request->user()->supportMessages()->latest('created_at')->paginate(10);

        $orders = $request->user()->orders()->latest('created_at')->limit(20)->pluck('order_number');

        return view('support.index', compact('messages', 'orders'));
    }

    public function store(Request $request, Notifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'order_number' => ['nullable', 'string', 'max:50'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $subject = $data['subject'];
        if (! empty($data['order_number'])) {
            // Only reference the customer's own orders.
            $owned = $request->user()->orders()->where('order_number', $data['order_number'])->exists();
            if ($owned) {
                $subject = "[{$data['order_number']}] {$subject}";
            }
        }

        $request->user()->supportMessages()->create([
            'subject' => mb_substr($subject, 0, 200),
            'message' => $data['message'],
            'status' => SupportStatus::Open,
        ]);

        $notifier->sendToAdmins('New support message', "{$request->user()->full_name}: {$subject}");

        return back()->with('status', __('Message sent. Our team will reply here.'));
    }
}
