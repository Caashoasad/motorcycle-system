<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SupportStatus;
use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use App\Services\AdminActivityLogger;
use App\Services\Notifier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin inbox for the messages people send from the Support page. */
class SupportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(SupportStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $like = '%'.addcslashes($filters['q'] ?? '', '%_\\').'%';

        $messages = SupportMessage::with('user:id,full_name,email,phone,role')
            ->when($filters['status'] ?? null, fn (Builder $b, $s) => $b->where('status', $s))
            ->when($filters['q'] ?? null, fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('subject', 'like', $like)->orWhere('message', 'like', $like)
                ->orWhereHas('user', fn (Builder $u) => $u->where('full_name', 'like', $like)->orWhere('phone', 'like', $like))))
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $counts = SupportMessage::selectRaw('status, COUNT(*) as total')->groupBy('status')->toBase()->pluck('total', 'status');

        return view('admin.support.index', compact('messages', 'counts', 'filters'));
    }

    /** Reply and/or move the ticket along. An empty reply never erases one already sent. */
    public function update(Request $request, SupportMessage $supportMessage, AdminActivityLogger $log, Notifier $notifier): RedirectResponse
    {
        $data = $request->validateWithBag("ticket{$supportMessage->id}", [
            'status' => ['required', Rule::enum(SupportStatus::class)],
            'admin_response' => [
                Rule::requiredIf($request->input('status') === SupportStatus::Resolved->value && ! $supportMessage->admin_response),
                'nullable', 'string', 'max:3000',
            ],
        ], ['admin_response.required' => __('Write a reply before marking this as resolved.')]);

        $supportMessage->fill(['status' => $data['status']]);
        if (! empty($data['admin_response'])) {
            $supportMessage->admin_response = $data['admin_response'];
        }

        if (! $supportMessage->isDirty()) {
            return back()->with('status', __('Nothing to update.'));
        }

        $replied = $supportMessage->isDirty('admin_response');
        $supportMessage->save();

        $notifier->send($supportMessage->user_id,
            $replied ? 'Support replied to your message' : 'Support request updated',
            $replied
                ? "\"{$supportMessage->subject}\": open Support to read the reply."
                : "\"{$supportMessage->subject}\" is now {$supportMessage->status->englishLabel()}.");
        $log->log($request->user(), $replied ? 'support.reply' : 'support.status',
            "Support message #{$supportMessage->id} set to {$supportMessage->status->value}");

        return back()->with('status', $replied ? __('Reply sent.') : __('Status updated.'));
    }
}
