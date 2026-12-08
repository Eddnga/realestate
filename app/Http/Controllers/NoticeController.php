<?php

namespace App\Http\Controllers;

use App\Models\MessageLog;
use App\Models\Notice;
use App\Models\Property;
use App\Services\NoticeService;
use App\Services\Sms\SmsSegments;
use App\Support\CurrentAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Landlords send SMS notices to all tenants, one property, or those who owe; and see every SMS sent. */
class NoticeController extends Controller
{
    public function __construct(private CurrentAccount $current, private NoticeService $notices) {}

    public function index(): View
    {
        return view('notices.index', [
            'notices' => Notice::with('sender', 'property')->latest()->limit(50)->get(),
            'properties' => Property::orderBy('name')->get(['id', 'name']),
            'balance' => (int) $this->current->account()->fresh()->sms_balance,
        ]);
    }

    /** Live count for the modal: how many tenants and SMS credits this notice will use. */
    public function preview(Request $request): JsonResponse
    {
        $n = $this->notices->recipients((string) $request->query('audience', 'all'), $request->integer('property') ?: null)->count();
        $segments = SmsSegments::count((string) $request->query('body', ''));

        return response()->json(['recipients' => $n, 'segments' => $segments, 'credits' => $n * $segments]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'audience' => ['required', Rule::in(['all', 'property', 'owing'])],
            'property_id' => ['nullable', 'required_if:audience,property', 'integer'],
            'body' => ['required', 'string', 'max:459'],
        ], ['property_id.required_if' => 'Choose the property.']);

        if ($data['audience'] === 'property') {
            Property::findOrFail($data['property_id']);
        }

        $people = $this->notices->recipients($data['audience'], $data['property_id'] ?? null);
        $needed = $people->count() * SmsSegments::count($data['body']);
        $balance = (int) $this->current->account()->fresh()->sms_balance;

        if ($people->isEmpty()) {
            return back()->withInput()->withErrors(['audience' => 'No tenants match that choice.']);
        }
        if ($needed > $balance) {
            return back()->withInput()->withErrors(['body' => "This needs {$needed} SMS credits and you have {$balance}. Shorten the message or top up."]);
        }

        $notice = $this->notices->send($data['audience'], $data['property_id'] ?? null, $data['body'], $request->user());

        return redirect()->route('notices.index')
            ->with('status', "Notice sent to {$notice->recipients} ".str('tenant')->plural($notice->recipients)." ({$notice->credits} SMS credits).");
    }

    public function messages(Request $request): View
    {
        $status = $request->query('status');

        return view('notices.messages', [
            'messages' => MessageLog::where('account_id', $this->current->id())
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest()->paginate(50)->withQueryString(),
            'status' => $status,
            'balance' => (int) $this->current->account()->fresh()->sms_balance,
        ]);
    }
}
