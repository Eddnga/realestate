<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Notice;
use App\Models\User;
use App\Services\Sms\SmsSegments;
use App\Support\CurrentAccount;
use Illuminate\Support\Collection;

/** SMS notices to tenants: everyone, one property, or only those who owe. */
class NoticeService
{
    public function __construct(private SmsSender $sms, private CurrentAccount $current) {}

    /** @return Collection<int, array{name:string, phone:string, unit:string}> one entry per phone */
    public function recipients(string $audience, ?int $propertyId = null, ?array $propertyIds = null): Collection
    {
        return Lease::with('tenant.user', 'unit')
            ->whereIn('status', ['active', 'notice'])
            ->whereHas('unit', function ($q) use ($audience, $propertyId, $propertyIds) {
                if ($propertyIds !== null) {
                    $q->whereIn('property_id', $propertyIds);
                }
                if ($audience === 'property' && $propertyId) {
                    $q->where('property_id', $propertyId);
                }
            })
            ->when($audience === 'owing', fn ($q) => $q->whereIn('id',
                Invoice::whereIn('status', ['open', 'partial'])->where('balance_cents', '>', 0)->select('lease_id')))
            ->get()
            ->filter(fn ($l) => $l->tenant->user->phone)
            ->map(fn ($l) => ['name' => $l->tenant->user->name, 'phone' => $l->tenant->user->phone, 'unit' => $l->unit->code])
            ->unique('phone')->values();
    }

    /** {name} and {unit} in the message are filled in for each tenant. */
    public function send(string $audience, ?int $propertyId, string $body, User $by, ?array $propertyIds = null): Notice
    {
        $people = $this->recipients($audience, $propertyId, $propertyIds);
        $before = (int) $this->current->account()->fresh()->sms_balance;

        foreach ($people as $p) {
            $text = str_replace(['{name}', '{unit}'], [explode(' ', $p['name'])[0], $p['unit']], $body);
            $this->sms->send($p['phone'], $text, $this->current->id(), 'notice');
        }

        $after = (int) $this->current->account()->fresh()->sms_balance;

        return Notice::create([
            'sent_by' => $by->id,
            'audience' => $audience,
            'property_id' => $audience === 'property' ? $propertyId : null,
            'body' => $body,
            'recipients' => $people->count(),
            'sent' => $people->count() ? (int) round(($before - $after) / max(1, SmsSegments::count($body))) : 0,
            'credits' => $before - $after,
        ]);
    }
}
