<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Audit::$enabled = false; // seed data isn't anyone's action
        $plans = [
            ['Starter', 'starter', 10, 100000, null, ['whatsapp' => false]],
            ['Growth', 'growth', 50, 350000, null, ['whatsapp' => true, 'reports' => true]],
            ['Pro', 'pro', 200, 900000, null, ['whatsapp' => true, 'reports' => true, 'sender_id' => true]],
            ['Agency', 'agency', null, 0, 4000, ['whatsapp' => true, 'reports' => true, 'sender_id' => true, 'branding' => true]],
        ];

        foreach ($plans as [$name, $slug, $max, $price, $perUnit, $features]) {
            Plan::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'max_units' => $max, 'price_cents' => $price,
                'per_unit_cents' => $perUnit, 'features' => $features,
            ]);
        }

        // Platform admin. The repo is public, so this password is forced to change at first login.
        $admin = User::firstOrNew(['phone' => '254700000000']);
        if ($admin->exists) {
            $admin->forceFill(['is_platform_admin' => true])->save();
        } else {
            $admin->forceFill([
                'name' => 'Platform Admin',
                'email' => 'admin@rentdesk.test',
                'password' => 'change-me-now',
                'is_platform_admin' => true,
                'must_change_password' => true,
            ])->save();
        }

        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
            $this->call(ListingDemoSeeder::class);
        }

        Audit::$enabled = true;
    }
}
