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

        if (! DB::table('users')->where('email', 'admin@shop.test')->exists()) {
            DB::table('users')->insert([
                'name' => 'Store Admin',
                'email' => 'admin@shop.test',
                'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
                'is_admin' => true,
                'country' => 'pk',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $categoryNames = ['Electronics', 'Fashion', 'Home', 'Beauty', 'Sports', 'Books', 'Toys', 'Grocery'];
        $categoryIds = [];
        foreach ($categoryNames as $name) {
            $categoryIds[$name] = DB::table('categories')->insertGetId(['name' => $name]);
        }

        $brandA = DB::table('brands')->insertGetId(['name' => 'Nova']);
        $brandB = DB::table('brands')->insertGetId(['name' => 'UrbanCraft']);
        $brandC = DB::table('brands')->insertGetId(['name' => 'River & Co']);

        $products = [];
        $catalog = [
            ['Electronics', $brandA, 'Wireless Earbuds', 8999],
            ['Electronics', $brandB, 'Smart Watch', 15999],
            ['Fashion', $brandB, 'Linen Shirt', 4499],
            ['Home', $brandA, 'Ceramic Mug Set', 2999],
            ['Beauty', $brandC, 'Skincare Kit', 5999],
            ['Sports', $brandA, 'Running Shoes', 11999],
            ['Books', $brandC, 'Cookbook Bundle', 2499],
            ['Grocery', $brandB, 'Organic Pantry Box', 3499],
        ];
        foreach ($catalog as [$cat, $brandId, $n, $p]) {
            $products[] = DB::table('products')->insertGetId([
                'category_id' => $categoryIds[$cat],
                'brand_id' => $brandId,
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
                $monthFactor = 1 + (0.22 * sin(($placed->month / 12) * 2 * M_PI));
                $weekendBoost = in_array($placed->dayOfWeekIso, [5, 6], true) ? 1.18 : 1.0;
                $growth = 1 + min(0.35, $orderCount / 8000);
                $total = (int) round(random_int(2800, 38000) * $monthFactor * $weekendBoost * $growth);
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
                    'month_key' => $placed->format('Y-m'),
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

        $salesRows = [
            ['Wireless Earbuds', 'Electronics', 'Nova', 540000],
            ['Smart Watch', 'Electronics', 'UrbanCraft', 720000],
            ['Linen Shirt', 'Fashion', 'UrbanCraft', 210000],
            ['Ceramic Mug Set', 'Home', 'Nova', 180000],
            ['Skincare Kit', 'Beauty', 'River & Co', 260000],
            ['Running Shoes', 'Sports', 'Nova', 390000],
            ['Cookbook Bundle', 'Books', 'River & Co', 95000],
            ['Organic Pantry Box', 'Grocery', 'UrbanCraft', 140000],
        ];
        foreach ($salesRows as $row) {
            DB::table('rpt_product_sales')->insert([
                'product_name' => $row[0],
                'category_name' => $row[1],
                'brand_name' => $row[2],
                'line_total' => $row[3],
            ]);
        }

        DB::table('rpt_customer_mix')->insert([
            ['customer_type' => 'new', 'count' => 420],
            ['customer_type' => 'returning', 'count' => 860],
        ]);

        foreach (['2024-06', '2024-07', '2024-08', '2024-09', '2024-10', '2024-11'] as $cohort) {
            foreach (range(0, 5) as $offset) {
                DB::table('rpt_cohorts')->insert([
                    'cohort_month' => $cohort,
                    'month_offset' => $offset,
                    'count' => max(8, 140 - ($offset * 22)),
                ]);
            }
        }

        foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $day) {
            foreach (['09:00', '12:00', '15:00', '18:00', '21:00'] as $hour) {
                DB::table('rpt_heatmaps')->insert(['weekday' => $day, 'hour_bucket' => $hour, 'count' => random_int(12, 120)]);
            }
        }

        foreach (['2024-11', '2024-12', '2025-01', '2025-02', '2025-03', '2025-04'] as $m) {
            DB::table('rpt_refunds')->insert([
                'month_label' => Carbon::createFromFormat('Y-m', $m)->format('M Y'),
                'count' => random_int(4, 28),
            ]);
        }

        DB::table('rpt_coupons')->insert([
            ['coupon_code' => 'EID25', 'discount_amount' => 88000],
            ['coupon_code' => 'WELCOME10', 'discount_amount' => 42000],
            ['coupon_code' => 'FREESHIP', 'discount_amount' => 19000],
        ]);

        DB::table('inventory_levels')->insert([
            ['product_name' => 'Wireless Earbuds', 'quantity' => 12, 'stock_value' => 108000],
            ['product_name' => 'Linen Shirt', 'quantity' => 4, 'stock_value' => 18000],
            ['product_name' => 'Skincare Kit', 'quantity' => 9, 'stock_value' => 54000],
        ]);

        DB::table('rpt_payment_mix')->insert([
            ['method' => 'card', 'count' => (int) ($orderCount * 0.52)],
            ['method' => 'cod', 'count' => (int) ($orderCount * 0.31)],
            ['method' => 'wallet', 'count' => (int) ($orderCount * 0.17)],
        ]);

        $funnelCart = (int) ($orderCount * 1.35);
        $funnelCheckout = (int) ($orderCount * 1.08);
        $funnelPayment = (int) ($orderCount * 0.92);
        DB::table('rpt_funnel')->insert([
            ['funnel_step' => 'cart', 'count' => $funnelCart],
            ['funnel_step' => 'checkout', 'count' => $funnelCheckout],
            ['funnel_step' => 'payment', 'count' => $funnelPayment],
            ['funnel_step' => 'completed', 'count' => $orderCount],
        ]);

        foreach ($products as $pid) {
            DB::table('product_reviews')->insert(['product_id' => $pid, 'rating' => random_int(3, 5)]);
        }

        DB::table('rpt_shipping')->insert([
            ['carrier' => 'TCS', 'delivery_days' => 2.4, 'shipments' => 540],
            ['carrier' => 'Leopard', 'delivery_days' => 3.1, 'shipments' => 410],
            ['carrier' => 'DHL', 'delivery_days' => 1.8, 'shipments' => 220],
        ]);
    }
}
