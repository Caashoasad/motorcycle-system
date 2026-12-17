<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $like = '%'.addcslashes($q, '%_\\').'%';

        $logs = AdminActivityLog::with('admin:id,full_name')
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('action', 'like', $like)->orWhere('description', 'like', $like)))
            ->latest('created_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.activity.index', compact('logs', 'q'));
    }
}
