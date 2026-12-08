<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Enums\Role;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceUpdate;
use App\Models\Membership;
use App\Models\Unit;
use App\Models\User;
use App\Support\CurrentAccount;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Repair requests: open → assigned → in progress → (awaiting approval) → resolved → closed.
 * Every step is written to the timeline (maintenance_updates) and the right person gets an SMS.
 */
class MaintenanceService
{
    public const STATUSES = [
        'open' => 'New',
        'assigned' => 'Assigned',
        'in_progress' => 'In progress',
        'awaiting_approval' => 'Needs approval',
        'resolved' => 'Fixed, waiting for tenant',
        'closed' => 'Closed',
        'cancelled' => 'Cancelled',
    ];

    public const CATEGORIES = ['plumbing' => 'Plumbing', 'electrical' => 'Electrical', 'security' => 'Security & locks',
        'cleaning' => 'Cleaning & garbage', 'structure' => 'Walls, roof & floors', 'appliance' => 'Appliances', 'other' => 'Other'];

    public const AUTO_CLOSE_DAYS = 3;

    public function __construct(private SmsSender $sms, private CurrentAccount $current, private BillingService $billing) {}

    /** @param UploadedFile[] $photos */
    public function create(Unit $unit, User $by, array $data, array $photos = []): MaintenanceRequest
    {
        $unit->loadMissing('property.caretakers');
        $caretaker = $unit->property->caretakers->first();

        $request = DB::transaction(function () use ($unit, $by, $data, $photos, $caretaker) {
            $request = MaintenanceRequest::create([
                'unit_id' => $unit->id,
                'raised_by' => $by->id,
                'assigned_to' => $caretaker?->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'category' => $data['category'],
                'priority' => $data['priority'],
                'status' => $caretaker ? 'assigned' : 'open',
            ]);

            $this->log($request, $by, 'open', 'Reported', $photos);

            return $request;
        });

        $text = "New repair at {$unit->code}: {$request->title} (".ucfirst($request->priority).' priority). '.route('maintenance.show', $request->id);
        if ($caretaker?->phone) {
            $this->sms->send($caretaker->phone, $text, $this->current->id(), 'repair_new');
        }
        if ($request->priority === 'high' || ! $caretaker) {
            $this->notifyLandlords("Urgent: {$text}");
        }

        return $request;
    }

    public function assign(MaintenanceRequest $request, User $caretaker, User $by): void
    {
        $request->update(['assigned_to' => $caretaker->id, 'status' => in_array($request->status, ['open', 'assigned'], true) ? 'assigned' : $request->status]);
        $this->log($request, $by, $request->status, "Assigned to {$caretaker->name}");

        if ($caretaker->phone) {
            $this->sms->send($caretaker->phone, "Repair assigned to you at {$request->unit->code}: {$request->title}. ".route('maintenance.show', $request->id), $this->current->id(), 'repair_assigned');
        }
    }

    public function start(MaintenanceRequest $request, User $by): void
    {
        $this->expect($request, ['open', 'assigned']);
        $request->update(['status' => 'in_progress', 'assigned_to' => $request->assigned_to ?? $by->id]);
        $this->log($request, $by, 'in_progress', 'Work started');
        $this->tellTenant($request, "Work has started on your repair: {$request->title}.");
    }

    /** @param UploadedFile[] $photos */
    public function note(MaintenanceRequest $request, User $by, string $note, array $photos = []): void
    {
        $this->log($request, $by, $request->status, $note, $photos);
    }

    /**
     * Caretaker or landlord marks it fixed with the cost. A caretaker's cost above the landlord's
     * limit waits for approval; otherwise it goes to the tenant to confirm.
     *
     * @param UploadedFile[] $photos
     */
    public function resolve(MaintenanceRequest $request, User $by, Role $role, int $costCents, string $chargeTo, ?string $note, array $photos = []): void
    {
        $this->expect($request, ['open', 'assigned', 'in_progress']);
        $limit = $this->current->account()->repair_approval_limit_cents;
        $needsApproval = $role !== Role::Landlord && $costCents > $limit;

        $request->update([
            'cost_cents' => $costCents,
            'charge_to' => $chargeTo,
            'status' => $needsApproval ? 'awaiting_approval' : 'resolved',
            'resolved_at' => $needsApproval ? null : now(),
            'approved_by' => $role === Role::Landlord && $costCents > 0 ? $by->id : null,
        ]);

        $costText = $costCents ? ' Cost '.Money::format($costCents).($chargeTo === 'tenant' ? ', charged to tenant.' : '.') : '';
        $this->log($request, $by, $request->status, trim(($needsApproval ? 'Fixed, cost needs approval.' : 'Marked fixed.').$costText.' '.($note ?? '')), $photos);

        if ($needsApproval) {
            $this->notifyLandlords("Approve ".Money::format($costCents)." for {$request->title} at {$request->unit->code}? ".route('maintenance.show', $request->id));
        } else {
            $this->afterResolved($request);
        }
    }

    public function approve(MaintenanceRequest $request, User $by): void
    {
        $this->expect($request, ['awaiting_approval']);
        $request->update(['status' => 'resolved', 'approved_by' => $by->id, 'resolved_at' => now()]);
        $this->log($request, $by, 'resolved', 'Cost approved');
        $this->afterResolved($request);
    }

    public function reject(MaintenanceRequest $request, User $by, ?string $reason): void
    {
        $this->expect($request, ['awaiting_approval']);
        $request->update(['status' => 'in_progress', 'cost_cents' => 0]);
        $this->log($request, $by, 'in_progress', 'Cost not approved'.($reason ? ": {$reason}" : '').'. Please get a new quote.');

        $caretaker = $request->assignee;
        if ($caretaker?->phone) {
            $this->sms->send($caretaker->phone, "Cost for {$request->title} at {$request->unit->code} was not approved".($reason ? ": {$reason}" : '').'.', $this->current->id(), 'repair_rejected');
        }
    }

    /** Tenant (or landlord on their behalf) confirms it's fixed. */
    public function confirm(MaintenanceRequest $request, User $by, string $note = 'Tenant confirmed it\'s fixed'): void
    {
        $this->expect($request, ['resolved']);
        $request->update(['status' => 'closed', 'closed_at' => now()]);
        $this->log($request, $by, 'closed', $note);
    }

    public function reopen(MaintenanceRequest $request, User $by, ?string $reason): void
    {
        $this->expect($request, ['resolved', 'closed']);
        $request->update(['status' => 'in_progress', 'resolved_at' => null, 'closed_at' => null]);
        $this->log($request, $by, 'in_progress', 'Not fixed'.($reason ? ": {$reason}" : ''));

        $caretaker = $request->assignee;
        if ($caretaker?->phone) {
            $this->sms->send($caretaker->phone, "Reopened at {$request->unit->code}: {$request->title}".($reason ? " — {$reason}" : '').'.', $this->current->id(), 'repair_reopened');
        }
    }

    public function cancel(MaintenanceRequest $request, User $by): void
    {
        $this->expect($request, ['open', 'assigned']);
        $request->update(['status' => 'cancelled', 'closed_at' => now()]);
        $this->log($request, $by, 'cancelled', 'Cancelled');
    }

    /** Daily: fixed requests the tenant never answered close themselves. */
    public function autoClose(): int
    {
        $n = 0;
        MaintenanceRequest::where('status', 'resolved')
            ->where('resolved_at', '<=', now()->subDays(self::AUTO_CLOSE_DAYS))
            ->each(function (MaintenanceRequest $r) use (&$n) {
                $r->update(['status' => 'closed', 'closed_at' => now()]);
                $this->log($r, null, 'closed', 'Closed automatically: no reply from the tenant in '.self::AUTO_CLOSE_DAYS.' days');
                $n++;
            });

        return $n;
    }

    private function afterResolved(MaintenanceRequest $request): void
    {
        // Damage the tenant caused: a one-off charge on their next invoice
        if ($request->charge_to === 'tenant' && $request->cost_cents > 0) {
            $lease = Lease::where('unit_id', $request->unit_id)->whereIn('status', ['active', 'notice'])->first();
            if ($lease) {
                $this->billing->chargeOnce($lease, "Repair: {$request->title}", $request->cost_cents);
            }
        }

        $this->tellTenant($request, "Your repair \"{$request->title}\" is marked fixed. Not fixed? Reopen it within ".self::AUTO_CLOSE_DAYS.' days: '.route('maintenance.show', $request->id));
    }

    /** @param UploadedFile[] $photos */
    private function log(MaintenanceRequest $request, ?User $by, string $status, ?string $note, array $photos = []): void
    {
        $paths = [];
        foreach (array_slice($photos, 0, 5) as $photo) {
            $paths[] = $photo->store("repairs/{$request->account_id}/{$request->id}", 'local');
        }

        MaintenanceUpdate::create([
            'maintenance_request_id' => $request->id,
            'user_id' => $by?->id,
            'status' => $status,
            'note' => $note,
            'photos' => $paths ?: null,
        ]);
    }

    private function tellTenant(MaintenanceRequest $request, string $text): void
    {
        $phone = Lease::with('tenant.user')->where('unit_id', $request->unit_id)->whereIn('status', ['active', 'notice'])->first()?->tenant->user->phone;
        if ($phone) {
            $this->sms->send($phone, $text, $this->current->id(), 'repair_tenant');
        }
    }

    private function notifyLandlords(string $text): void
    {
        Membership::with('user')->where('account_id', $this->current->id())->where('role', Role::Landlord->value)->get()
            ->each(fn ($m) => $m->user->phone ? $this->sms->send($m->user->phone, $text, $this->current->id(), 'repair_landlord') : null);
    }

    private function expect(MaintenanceRequest $request, array $statuses): void
    {
        if (! in_array($request->status, $statuses, true)) {
            throw new LogicException('This repair is "'.(self::STATUSES[$request->status] ?? $request->status).'", so that step isn\'t possible now.');
        }
    }
}
