<?php

namespace App\Http\Controllers\Landlord;

use App\Contracts\SmsSender;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\Property;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentAccount;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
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
            'move_out' => ['boolean'],
            'record_cash' => ['boolean'],
            'password' => ['required', 'string', Password::min(8)],
        ], ['phone.regex' => 'Enter a Kenyan mobile number, e.g. 0712 345 678.']);

        $accountId = $this->current->id();
        $passwordSet = false;

        DB::transaction(function () use ($data, $accountId, $request, &$passwordSet) {
            $user = User::firstOrCreate(['phone' => $data['phone']], ['name' => $data['name']]);

            // Only set the password if this landlord controls the login (see controlsLogin()).
            if ($this->controlsLogin($user)) {
                $this->setPassword($user, $data['password']);
                $passwordSet = true;
            }

            Membership::updateOrCreate(
                ['account_id' => $accountId, 'user_id' => $user->id, 'role' => Role::Caretaker->value],
                [
                    'permissions' => [
                        'add_tenants' => $request->boolean('add_tenants'),
                        'move_out' => $request->boolean('move_out'),
                        'record_cash' => $request->boolean('record_cash'),
                    ],
                    'invited_at' => now(),
                ],
            );

            $this->syncProperties($user, $data['property_ids'] ?? []);
        });

        $sms->send(
            $data['phone'],
            "{$this->current->account()->name} has added you as a caretaker on RentDesk. Log in at ".route('login')
                .' with this phone number'.($passwordSet ? ' and the password they gave you.' : '.'),
            $accountId,
            'caretaker_invite',
        );

        return back()->with('status', $passwordSet
            ? "{$data['name']} has been added. Give them their phone number and password; they'll choose a new password when they first log in."
            : "{$data['name']} has been added. This phone number already has a RentDesk login, so they keep their own password.");
    }

    /** Landlord sets a new password for a caretaker who forgot theirs (until SMS codes are live). */
    public function password(Request $request, int $membership): RedirectResponse
    {
        $m = $this->find($membership);
        $request->validate(['password' => ['required', 'string', Password::min(8)]]);

        if (! $this->controlsLogin($m->user)) {
            return back()->withErrors(['password' => "{$m->user->name} also uses RentDesk with another landlord, so only they can change their password."]);
        }

        $this->setPassword($m->user, $request->input('password'));

        return back()->with('status', "New password set for {$m->user->name}. They'll be asked to change it when they log in.");
    }

    /**
     * A landlord may set a caretaker's password only if that login belongs to this account alone:
     * never for a platform admin or someone who is also a landlord, caretaker or tenant elsewhere,
     * or one landlord could take over a login another landlord's people rely on.
     */
    private function controlsLogin(User $user): bool
    {
        if ($user->is_platform_admin) {
            return false;
        }

        return ! Membership::where('user_id', $user->id)->where('account_id', '!=', $this->current->id())->exists();
    }

    private function setPassword(User $user, string $password): void
    {
        $user->forceFill(['password' => $password, 'must_change_password' => true, 'remember_token' => null])->save();
        Audit::record('caretaker.password_set', "Set a temporary password for {$user->name}", $user, accountId: $this->current->id());
    }

    public function update(Request $request, int $membership): RedirectResponse
    {
        $m = $this->find($membership);

        $request->validate(['property_ids' => ['array'], 'property_ids.*' => ['integer']]);

        $m->update(['permissions' => [
            'add_tenants' => $request->boolean('add_tenants'),
            'move_out' => $request->boolean('move_out'),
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
