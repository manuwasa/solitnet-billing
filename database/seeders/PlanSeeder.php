<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Bronze', 'slug' => 'bronze', 'price' => 0, 'billing_period' => 'monthly',
                'max_routers' => 1, 'max_customers' => 50,
                'features' => ['hotspot', 'pppoe', 'reports_basic'],
                'sort_order' => 1,
            ],
            [
                'name' => 'Silver', 'slug' => 'silver', 'price' => 199000, 'billing_period' => 'monthly',
                'max_routers' => 5, 'max_customers' => 300,
                'features' => ['hotspot', 'pppoe', 'reports_basic', 'payment_gateway', 'whatsapp', 'vouchers'],
                'sort_order' => 2,
            ],
            [
                'name' => 'Gold', 'slug' => 'gold', 'price' => 399000, 'billing_period' => 'monthly',
                'max_routers' => 15, 'max_customers' => 1000,
                'features' => ['hotspot', 'pppoe', 'reports_basic', 'payment_gateway', 'whatsapp', 'vouchers', 'tickets', 'inventory'],
                'sort_order' => 3,
            ],
            [
                'name' => 'Platinum', 'slug' => 'platinum', 'price' => 799000, 'billing_period' => 'monthly',
                'max_routers' => null, 'max_customers' => null,
                'features' => ['hotspot', 'pppoe', 'reports_basic', 'payment_gateway', 'whatsapp', 'vouchers', 'tickets', 'inventory', 'api'],
                'sort_order' => 4,
            ],
        ];

        foreach ($plans as $p) {
            Plan::updateOrCreate(['slug' => $p['slug']], $p);
        }
    }
}
