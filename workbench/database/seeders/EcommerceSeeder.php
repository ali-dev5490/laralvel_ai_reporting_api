<?php

declare(strict_types=1);

namespace Workbench\Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EcommerceSeeder extends Seeder
{
    public function run(bool $fullHistory = true): void
    {
        $months = $fullHistory ? 18 : 3;
        $pk = DB::table('countries')->insertGetId(['code' => 'pk', 'name' => 'Pakistan']);
        $ae = DB::table('countries')->insertGetId(['code' => 'ae', 'name' => 'UAE']);
        $karachi = DB::table('cities')->insertGetId(['country_id' => $pk, 'name' => 'Karachi']);
        $lahore = DB::table('cities')->insertGetId(['country_id' => $pk, 'name' => 'Lahore']);
        $dubai = DB::table('cities')->insertGetId(['country_id' => $ae, 'name' => 'Dubai']);

        DB::table('users')->insert([
            'name' => 'Store Admin',
            'email' => 'admin@shop.test',
            'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
            'is_admin' => true,
            'country' => 'pk',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $catElectronics = DB::table('categories')->insertGetId(['name' => 'Electronics']);
        $catFashion = DB::table('categories')->insertGetId(['name' => 'Fashion']);
        $catHome = DB::table('categories')->insertGetId(['name' => 'Home']);
        $brandA = DB::table('brands')->insertGetId(['name' => 'Nova']);
        $brandB = DB::table('brands')->insertGetId(['name' => 'UrbanCraft']);

        $products = [];
        foreach ([
            [$catElectronics, $brandA, 'Wireless Earbuds', 8999],
            [$catElectronics, $brandB, 'Smart Watch', 15999],
            [$catFashion, $brandB, 'Linen Shirt', 4499],
            [$catHome, $brandA, 'Ceramic Mug Set', 2999],
        ] as [$c, $b, $n, $p]) {
            $products[] = DB::table('products')->insertGetId([
                'category_id' => $c,
                'brand_id' => $b,
                'name' => $n,
                'price' => $p,
            ]);
        }

        $customerId = DB::table('customers')->insertGetId([
            'name' => 'Ayesha Khan', 'email' => 'ayesha@shop.test', 'password' => 'hash', 'customer_type' => 'returning',
            'created_at' => now()->subMonths(14), 'updated_at' => now(),
        ]);

        $start = Carbon::now()->subMonths($months)->startOfMonth();
        $end = Carbon::now();
        $cursor = $start->copy();
        $orderCount = 0;
        while ($cursor <= $end) {
            $perDay = $fullHistory ? random_int(2, 8) : 1;
            for ($i = 0; $i < $perDay; $i++) {
                $placed = $cursor->copy()->addHours(random_int(8, 20));
                $total = random_int(2500, 45000);
                $city = [$karachi, $lahore, $dubai][array_rand([$karachi, $lahore, $dubai])];
                $country = $city === $dubai ? 'ae' : 'pk';
                $oid = DB::table('orders')->insertGetId([
                    'customer_id' => $customerId,
                    'city_id' => $city,
                    'total' => $total,
                    'status' => ['completed', 'processing', 'refunded'][array_rand(['completed', 'processing', 'refunded'])],
                    'country_code' => $country,
                    'customer_name' => 'Ayesha Khan',
                    'placed_on' => $placed->toDateString(),
                    'week_label' => $placed->format('o-\\WW'),
                    'month_label' => $placed->format('M Y'),
                    'year_label' => $placed->format('Y'),
                    'weekday' => $placed->format('l'),
                    'hour_bucket' => $placed->format('H:00'),
                    'placed_at' => $placed,
                    'created_at' => $placed,
                    'updated_at' => $placed,
                ]);
                DB::table('payments')->insert([
                    'order_id' => $oid,
                    'method' => ['card', 'cod', 'wallet'][array_rand(['card', 'cod', 'wallet'])],
                    'amount' => $total,
                    'card_number' => '4111111111111111',
                    'cvv' => '123',
                ]);
                $orderCount++;
            }
            $cursor->addDay();
        }

        DB::table('rpt_product_sales')->insert([
            ['product_name' => 'Wireless Earbuds', 'category_name' => 'Electronics', 'brand_name' => 'Nova', 'line_total' => 540000],
            ['product_name' => 'Smart Watch', 'category_name' => 'Electronics', 'brand_name' => 'UrbanCraft', 'line_total' => 720000],
            ['product_name' => 'Linen Shirt', 'category_name' => 'Fashion', 'brand_name' => 'UrbanCraft', 'line_total' => 210000],
        ]);

        DB::table('rpt_customer_mix')->insert([
            ['customer_type' => 'new', 'count' => 420],
            ['customer_type' => 'returning', 'count' => 860],
        ]);

        foreach (range(0, 5) as $offset) {
            DB::table('rpt_cohorts')->insert([
                'cohort_month' => '2024-'.str_pad((string) (6 + $offset), 2, '0', STR_PAD_LEFT),
                'month_offset' => $offset,
                'count' => max(10, 120 - ($offset * 18)),
            ]);
        }

        foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day) {
            foreach (['09:00', '12:00', '15:00', '18:00', '21:00'] as $hour) {
                DB::table('rpt_heatmaps')->insert(['weekday' => $day, 'hour_bucket' => $hour, 'count' => random_int(5, 90)]);
            }
        }

        foreach (['Jan 2025', 'Feb 2025', 'Mar 2025', 'Apr 2025'] as $m) {
            DB::table('rpt_refunds')->insert(['month_label' => $m, 'count' => random_int(4, 22)]);
        }

        DB::table('rpt_coupons')->insert([
            ['coupon_code' => 'EID25', 'discount_amount' => 88000],
            ['coupon_code' => 'WELCOME10', 'discount_amount' => 42000],
        ]);

        DB::table('inventory_levels')->insert([
            ['product_name' => 'Wireless Earbuds', 'quantity' => 12, 'stock_value' => 108000],
            ['product_name' => 'Linen Shirt', 'quantity' => 4, 'stock_value' => 18000],
        ]);

        DB::table('rpt_funnel')->insert([
            ['funnel_step' => 'cart', 'count' => 3200],
            ['funnel_step' => 'checkout', 'count' => 2100],
            ['funnel_step' => 'payment', 'count' => 1700],
            ['funnel_step' => 'completed', 'count' => $orderCount > 0 ? $orderCount : 1500],
        ]);

        foreach ($products as $pid) {
            DB::table('product_reviews')->insert(['product_id' => $pid, 'rating' => random_int(3, 5)]);
        }

        DB::table('rpt_shipping')->insert([
            ['carrier' => 'TCS', 'delivery_days' => 2.4, 'shipments' => 540],
            ['carrier' => 'Leopard', 'delivery_days' => 3.1, 'shipments' => 410],
        ]);
    }
}
