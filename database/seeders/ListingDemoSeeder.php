<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Account;
use App\Models\Area;
use App\Models\Lease;
use App\Models\ListingEnquiry;
use App\Models\ListingPhoto;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Sample listings for RentDesk Houses: 3 demo landlords, 5 properties in 5 open areas, a mix of empty,
 * occupied and on-notice houses, with photos, map pins and a few viewing requests.
 * Sample data only: names, phone numbers and pins are made up (pins are near each estate, not real gates),
 * and the photos are illustrations from database/seeders/listing-photos.
 *
 *   php artisan db:seed --class=ListingDemoSeeder
 *
 * Landlord logins (password "password"): 0711 000 101, 0711 000 102, 0711 000 103.
 */
class ListingDemoSeeder extends Seeder
{
    private const PHOTOS = __DIR__.'/listing-photos/';

    public function run(): void
    {
        if (Account::where('name', 'Wanjiru Homes')->exists()) {
            $this->command?->warn('Sample listings are already seeded.');
            return;
        }

        Audit::withoutAuditing(function () {
            $areas = collect([
                ['Kilimani', 'Nairobi'], ['Parklands', 'Nairobi'], ['Rongai', 'Kajiado'], ['Kahawa Sukari', 'Nairobi'], ['Syokimau', 'Machakos'],
            ])->mapWithKeys(fn ($a) => [$a[0] => tap(Area::firstOrCreate(['name' => $a[0]], ['town' => $a[1]]))->update(['is_live' => true])]);

            $landlords = [
                ['Wanjiru Homes', 'Grace Wanjiru', '254711000101', [
                    ['Kilimani Heights', 'KLH', 'Kilimani', -1.2900, 36.7830, 'Off Argwings Kodhek Road, opposite the petrol station', 'exact', 'ext-2.jpg',
                        'Modern apartments with a lift, backup generator and 24-hour security. Walking distance to Yaya Centre.',
                        ['Lift', 'Backup generator', 'Security guard', 'CCTV', 'Parking', 'Borehole'],
                        [['Studio', 25000, ['living-3.jpg', 'kitchen-1.jpg']], ['1 Bedroom', 35000, ['living-1.jpg', 'bed-1.jpg', 'kitchen-1.jpg']], ['2 Bedroom', 55000, ['living-2.jpg', 'bed-2.jpg', 'kitchen-2.jpg']]],
                        // label, type index, state: v = empty, o = occupied, n = tenant on notice
                        [['A1', 0, 'v'], ['A2', 0, 'o'], ['B1', 1, 'v'], ['B2', 1, 'o'], ['B3', 1, 'n'], ['C1', 2, 'v'], ['C2', 2, 'o'], ['C3', 2, 'o']]],
                    ['Parklands View', 'PKV', 'Parklands', -1.2620, 36.8150, 'Near the Aga Khan hospital, ask the guard for Parklands View', 'approximate', 'ext-5.jpg',
                        'Spacious family apartments on a quiet street, with a children\'s play area and gym.',
                        ['Lift', 'Backup generator', 'Security guard', 'Electric fence', 'Parking', 'Balcony'],
                        [['2 Bedroom', 60000, ['living-1.jpg', 'bed-2.jpg']], ['3 Bedroom', 85000, ['living-2.jpg', 'bed-1.jpg', 'kitchen-2.jpg']]],
                        [['1A', 0, 'o'], ['1B', 0, 'v'], ['2A', 1, 'o'], ['2B', 1, 'v'], ['3A', 1, 'o']]],
                ]],
                ['Ochieng Rentals', 'Tom Ochieng', '254711000102', [
                    ['Rongai Gardens', 'RGG', 'Rongai', -1.3960, 36.7600, 'Behind Tuskys Rongai, green gate after the second speed bump', 'exact', 'ext-1.jpg',
                        'Affordable, secure units with reliable borehole water. Five minutes to the Rongai matatu stage.',
                        ['Borehole', 'Water tank', 'Security guard', 'Near main road', 'Tiled floors'],
                        [['Bedsitter', 7000, ['living-3.jpg']], ['1 Bedroom', 12000, ['living-1.jpg', 'bed-1.jpg']], ['2 Bedroom', 18000, ['living-2.jpg', 'bed-2.jpg', 'kitchen-1.jpg']]],
                        [['G1', 0, 'v'], ['G2', 0, 'o'], ['G3', 0, 'v'], ['F1', 1, 'o'], ['F2', 1, 'v'], ['F3', 1, 'o'], ['S1', 2, 'n'], ['S2', 2, 'o']]],
                    ['Sukari Court', 'SKC', 'Kahawa Sukari', -1.1950, 36.9320, 'Off Kahawa Sukari Avenue, opposite the primary school', 'exact', 'ext-3.jpg',
                        'Quiet compound popular with students and young professionals. Close to Kenyatta University.',
                        ['Borehole', 'Wi-Fi ready', 'CCTV', 'Near school', 'Tiled floors'],
                        [['Single room', 5000, ['bed-1.jpg']], ['Bedsitter', 8000, ['living-3.jpg', 'kitchen-1.jpg']], ['1 Bedroom', 14000, ['living-1.jpg', 'bed-2.jpg']]],
                        [['1', 0, 'v'], ['2', 0, 'o'], ['3', 0, 'o'], ['4', 1, 'v'], ['5', 1, 'o'], ['6', 2, 'v']]],
                ]],
                ['Kamau Estates', 'Peter Kamau', '254711000103', [
                    ['Syokimau Ridge', 'SYR', 'Syokimau', -1.3590, 36.9300, 'Two minutes from Syokimau SGR station, white gate with the RentDesk sign', 'exact', 'ext-4.jpg',
                        'New family apartments near the SGR and expressway, with a garden and secure parking.',
                        ['Parking', 'Garden', 'Backup generator', 'Electric fence', 'Borehole', 'Balcony'],
                        [['1 Bedroom', 16000, ['living-3.jpg', 'bed-1.jpg']], ['2 Bedroom', 25000, ['living-1.jpg', 'bed-2.jpg', 'kitchen-2.jpg']], ['3 Bedroom', 38000, ['living-2.jpg', 'bed-1.jpg', 'kitchen-1.jpg']]],
                        [['A1', 0, 'o'], ['A2', 0, 'v'], ['B1', 1, 'v'], ['B2', 1, 'o'], ['B3', 1, 'o'], ['C1', 2, 'v'], ['C2', 2, 'n']]],
                ]],
            ];

            $tenantNo = 0;
            foreach ($landlords as [$business, $person, $phone, $properties]) {
                $account = Account::create([
                    'name' => $business, 'plan_id' => Plan::where('slug', 'growth')->value('id'), 'status' => 'active',
                    'renews_at' => now()->addMonths(3), 'sms_balance' => 200, 'paybill_display' => '522 533',
                ]);
                $user = User::create(['name' => $person, 'phone' => $phone, 'password' => 'password']);
                $user->forceFill(['last_login_at' => now()])->save();
                Membership::create(['account_id' => $account->id, 'user_id' => $user->id, 'role' => Role::Landlord->value]);

                app(CurrentAccount::class)->runAs($account, function () use ($account, $properties, $areas, &$tenantNo) {
                    foreach ($properties as [$name, $prefix, $area, $lat, $lng, $directions, $mode, $cover, $about, $amenities, $types, $units]) {
                        $property = Property::create([
                            'name' => $name, 'code_prefix' => $prefix, 'location' => $area.', '.$areas[$area]->town, 'water_rate_cents' => 15000,
                            'area_id' => $areas[$area]->id, 'lat' => $lat, 'lng' => $lng, 'directions' => $directions, 'location_mode' => $mode,
                            'listing_description' => $about, 'amenities' => $amenities, 'listings_enabled' => true, 'listing_approved_at' => now(),
                        ]);
                        $this->photo($property, null, $cover, 0);

                        $typeModels = [];
                        foreach ($types as $i => [$typeName, $rent, $photos]) {
                            $typeModels[$i] = UnitType::create([
                                'property_id' => $property->id, 'name' => $typeName, 'rent_cents' => $rent * 100,
                                'garbage_fee_cents' => $rent >= 20000 ? 50000 : 20000, 'deposit_cents' => $rent * 100, 'sort' => $i,
                            ]);
                            foreach ($photos as $k => $file) {
                                $this->photo($property, $typeModels[$i]->id, $file, $k);
                            }
                        }

                        foreach ($units as $j => [$label, $typeIndex, $state]) {
                            $type = $typeModels[$typeIndex];
                            $unit = Unit::create([
                                'property_id' => $property->id, 'unit_type_id' => $type->id, 'label' => $label, 'type' => $type->name,
                                'rent_cents' => $type->rent_cents, 'garbage_fee_cents' => $type->garbage_fee_cents, 'deposit_cents' => $type->deposit_cents,
                                'status' => $state === 'v' ? 'vacant' : 'occupied',
                            ]);
                            if ($state === 'v') {
                                $unit->forceFill(['listed_since' => now()->subDays(($j * 3) % 17 + 1)])->saveQuietly();
                                if ($j % 3 === 0) {
                                    ListingEnquiry::create(['unit_id' => $unit->id, 'name' => ['Brian Otieno', 'Aisha Mohamed', 'Kevin Kiprotich', 'Mercy Atieno'][$j % 4],
                                        'phone' => '2547'.str_pad((string) (12000000 + $j * 7919 + $tenantNo), 8, '0', STR_PAD_LEFT), 'preferred_date' => now()->addDays(2),
                                        'message' => 'Is it still available? I would like to view this weekend.']);
                                }
                                continue;
                            }

                            $tenantNo++;
                            $tenantUser = User::create(['name' => 'Sample Tenant '.$tenantNo, 'phone' => '2547200'.str_pad((string) $tenantNo, 5, '0', STR_PAD_LEFT)]);
                            Membership::create(['account_id' => $account->id, 'user_id' => $tenantUser->id, 'role' => Role::Tenant->value]);
                            Lease::create([
                                'unit_id' => $unit->id, 'tenant_id' => Tenant::create(['user_id' => $tenantUser->id])->id,
                                'start_date' => now()->subMonths(6 + $j)->startOfMonth(), 'rent_cents' => $unit->rent_cents, 'deposit_cents' => $unit->rent_cents,
                                'billing_day' => 5, 'opening_reading' => 100,
                                'status' => $state === 'n' ? 'notice' : 'active',
                                'notice_given_on' => $state === 'n' ? now()->subDays(10) : null, 'notice_days' => 30,
                            ]);
                        }
                    }
                });
            }
        });

        $this->command?->info('Sample listings ready: open /houses');
    }

    private function photo(Property $property, ?int $typeId, string $file, int $sort): void
    {
        $path = "listing-photos/{$property->account_id}/{$property->id}/".uniqid().'-'.$file;
        Storage::disk('local')->put($path, file_get_contents(self::PHOTOS.$file));
        ListingPhoto::create(['property_id' => $property->id, 'unit_type_id' => $typeId, 'path' => $path, 'sort' => $sort]);
    }
}
