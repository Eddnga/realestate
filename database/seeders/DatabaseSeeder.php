<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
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

        // Platform admin: change the password straight after your first login.
        User::updateOrCreate(['phone' => '254700000000'], [
            'name' => 'Platform Admin',
            'email' => 'admin@rentdesk.test',
            'password' => 'change-me-now',
            'is_platform_admin' => true,
        ]);

        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
