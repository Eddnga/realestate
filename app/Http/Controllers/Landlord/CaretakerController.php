<?php

namespace App\Http\Controllers\Landlord;

use App\Contracts\SmsSender;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\Property;
use App\Models\User;
use App\Support\CurrentAccount;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Landlord invites caretakers, chooses their properties and what they're allowed to do. */
class CaretakerController extends Controller
{
    public function __construct(private CurrentAccount $current) {}

    public function index(): View
    {
        $memberships = Membership::with('user')
            ->where('account_id', $this->current->id())
            ->where('role', Role::Caretaker->value)
            ->get();

        $properties = Property::orderBy('name')->get();
        $assigned = DB::table('property_user')
            ->whereIn('property_id', $properties->pluck('id'))
            ->get()->groupBy('user_id')
            ->map(fn ($rows) => $rows->pluck('property_id')->all());

        return view('landlord.caretakers', compact('memberships', 'properties', 'assigned'));
    }

    public function store(Request $request, SmsSender $sms): RedirectResponse
    {
        $request->merge(['phone' => Phone::normalize($request->input('phone')) ?? $request->input('phone')]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^254[17]\d{8}$/'],
            'property_ids' => ['array'],
            'property_ids.*' => ['integer'],
            'add_tenants' => ['boolean'],
            'record_cash' => ['boolean'],
        ], ['phone.regex' => 'Enter a Kenyan mobile number, e.g. 0712 345 678.']);

        $accountId = $this->current->id();

        DB::transaction(function () use ($data, $accountId, $request) {
            $user = User::firstOrCreate(['phone' => $data['phone']], ['name' => $data['name']]);

            Membership::updateOrCreate(
                ['account_id' => $accountId, 'user_id' => $user->id, 'role' => Role::Caretaker->value],
                [
                    'permissions' => [
                        'add_tenants' => $request->boolean('add_tenants'),
                        'record_cash' => $request->boolean('record_cash'),
                    ],
                    'invited_at' => now(),
                ],
            );

            $this->syncProperties($user, $data['property_ids'] ?? []);
        });

        $sms->send(
            $data['phone'],
            "{$this->current->account()->name} has added you as a caretaker on RentDesk. Log in with this phone number: ".route('login'),
            $accountId,
            'caretaker_invite',
        );

        return back()->with('status', "{$data['name']} has been added and sent an SMS invite.");
    }

    public function update(Request $request, int $membership): RedirectResponse
    {
        $m = $this->find($membership);

        $request->validate(['property_ids' => ['array'], 'property_ids.*' => ['integer']]);

        $m->update(['permissions' => [
            'add_tenants' => $request->boolean('add_tenants'),
            'record_cash' => $request->boolean('record_cash'),
        ]]);
        $this->syncProperties($m->user, $request->input('property_ids', []));

        return back()->with('status', "Updated {$m->user->name}.");
    }

    public function destroy(int $membership): RedirectResponse
    {
        $m = $this->find($membership);
        $this->syncProperties($m->user, []);
        $m->delete();

        return back()->with('status', "{$m->user->name} no longer has access.");
    }

    private function find(int $id): Membership
    {
        return Membership::with('user')
            ->where('account_id', $this->current->id())
            ->where('role', Role::Caretaker->value)
            ->findOrFail($id);
    }

    /** Only touches assignments to THIS account's properties (Property is account-scoped). */
    private function syncProperties(User $user, array $propertyIds): void
    {
        $ours = Property::pluck('id');
        $keep = $ours->intersect(array_map('intval', $propertyIds))->values()->all();

        DB::table('property_user')->where('user_id', $user->id)->whereIn('property_id', $ours)->delete();

        foreach ($keep as $pid) {
            DB::table('property_user')->insert([
                'property_id' => $pid, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
