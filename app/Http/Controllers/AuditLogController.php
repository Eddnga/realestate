<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\User;
use App\Support\CurrentAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;

/** The audit trail: landlords see their own account; the platform admin sees everything. */
class AuditLogController extends Controller
{
    public function landlord(Request $request, CurrentAccount $current): View
    {
        $accountId = $current->id();
        $query = AuditLog::where('account_id', $accountId);

        $people = User::whereIn('id', Membership::where('account_id', $accountId)->pluck('user_id'))->orderBy('name')->get(['id', 'name']);

        return $this->render($request, $query, ['people' => $people, 'admin' => false]);
    }

    public function admin(Request $request): View
    {
        $query = AuditLog::query()
            ->when($request->filled('account'), fn (Builder $q) => $request->query('account') === 'platform'
                ? $q->whereNull('account_id')
                : $q->where('account_id', $request->integer('account')));

        return $this->render($request, $query, [
            'people' => collect(),
            'accounts' => Account::orderBy('name')->get(['id', 'name']),
            'admin' => true,
        ]);
    }

    private function render(Request $request, Builder $query, array $extra): View
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $from = $request->date('from');
        $to = $request->date('to');
        $search = trim((string) $request->query('q'));

        $logs = $query
            ->with(['user:id,name', 'account:id,name'])
            ->when($request->filled('area'), fn ($q) => $q->where('action', 'like', $request->query('area').'.%'))
            ->when($request->filled('user'), fn ($q) => $q->where('user_id', $request->integer('user')))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from->startOfDay()))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to->endOfDay()))
            ->when($search !== '', fn ($q) => $q->where('description', 'like', '%'.addcslashes($search, '%_').'%'))
            ->latest('id')
            ->paginate(50)->withQueryString();

        return view('audit.index', $extra + [
            'logs' => $logs,
            'areas' => AuditLog::AREAS,
            'filters' => $request->only(['area', 'user', 'from', 'to', 'q', 'account']),
        ]);
    }
}
