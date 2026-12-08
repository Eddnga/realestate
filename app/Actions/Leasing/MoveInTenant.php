<?php

namespace App\Actions\Leasing;

use App\Contracts\SmsSender;
use App\Enums\Role;
use App\Models\Lease;
use App\Models\Membership;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\CurrentAccount;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Puts a tenant into a vacant unit: finds or creates their login (by phone), gives them the
 * tenant role in this account, creates the lease and marks the unit occupied. Sends a welcome SMS.
 */
class MoveInTenant
{
    public function __construct(private CurrentAccount $current, private SmsSender $sms) {}

    /**
     * @param  array{name:string, phone:string, id_number?:?string, next_of_kin_name?:?string, next_of_kin_phone?:?string,
     *               start_date:string, rent_cents:int, deposit_cents:int, billing_day:int, opening_reading?:?int}  $data
     * @param  UploadedFile[]  $documents
     */
    public function handle(Unit $unit, array $data, array $documents = [], bool $sendSms = true, ?User $by = null): Lease
    {
        $account = $this->current->account();

        $lease = DB::transaction(function () use ($unit, $data, $documents, $account, $by) {
            $unit = Unit::lockForUpdate()->findOrFail($unit->id);

            if ($unit->status === 'occupied' || $unit->activeLease()->exists()) {
                throw new RuntimeException("Unit {$unit->code} already has a tenant.");
            }

            $user = User::firstOrCreate(['phone' => $data['phone']], ['name' => $data['name']]);

            Membership::firstOrCreate(
                ['account_id' => $account->id, 'user_id' => $user->id, 'role' => Role::Tenant->value],
                ['invited_at' => now()],
            );

            $tenant = Tenant::firstOrNew(['user_id' => $user->id]);
            $tenant->fill([
                'id_number' => $data['id_number'] ?? $tenant->id_number,
                'next_of_kin_name' => $data['next_of_kin_name'] ?? $tenant->next_of_kin_name,
                'next_of_kin_phone' => $data['next_of_kin_phone'] ?? $tenant->next_of_kin_phone,
            ])->save();

            if ($documents) {
                $stored = $tenant->documents ?? [];
                foreach ($documents as $file) {
                    $stored[] = [
                        'name' => $file->getClientOriginalName(),
                        'path' => $file->store("tenant-documents/{$account->id}/{$tenant->id}", 'local'),
                        'uploaded_at' => now()->toDateString(),
                    ];
                }
                $tenant->update(['documents' => $stored]);
            }

            $lease = Lease::create([
                'unit_id' => $unit->id,
                'tenant_id' => $tenant->id,
                'start_date' => $data['start_date'],
                'rent_cents' => $data['rent_cents'],
                'deposit_cents' => $data['deposit_cents'],
                'billing_day' => $data['billing_day'],
                'opening_reading' => $data['opening_reading'] ?? null,
                'status' => 'active',
                'created_by' => $by?->id,
            ]);

            $unit->update(['status' => 'occupied']);

            return $lease;
        });

        if ($sendSms) {
            $paybill = $account->paybill_display ? " Pay rent to Paybill {$account->paybill_display}, account {$unit->code}." : '';
            $this->sms->send(
                $data['phone'],
                "Welcome to {$unit->property->name}, house {$unit->label}! Rent is ".Money::format($data['rent_cents'])." a month, due on day {$data['billing_day']}.{$paybill} See your bills: ".route('login'),
                $account->id,
                'tenant_welcome',
            );
        }

        return $lease;
    }
}
