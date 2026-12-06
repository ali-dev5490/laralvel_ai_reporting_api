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

        $customerProfiles = [
            ['name' => 'Ayesha Khan', 'email' => 'ayesha@shop.test', 'customer_type' => 'returning'],
            ['name' => 'Hassan Ali', 'email' => 'hassan@shop.test', 'customer_type' => 'returning'],
            ['name' => 'Fatima Noor', 'email' => 'fatima@shop.test', 'customer_type' => 'new'],
            ['name' => 'Omar Siddiqui', 'email' => 'omar@shop.test', 'customer_type' => 'returning'],
            ['name' => 'Zainab Malik', 'email' => 'zainab@shop.test', 'customer_type' => 'returning'],
            ['name' => 'Bilal Ahmed', 'email' => 'bilal@shop.test', 'customer_type' => 'new'],
            ['name' => 'Sana Iqbal', 'email' => 'sana@shop.test', 'customer_type' => 'returning'],
            ['name' => 'Usman Raza', 'email' => 'usman@shop.test', 'customer_type' => 'returning'],
            ['name' => 'Maryam Shah', 'email' => 'maryam@shop.test', 'customer_type' => 'new'],
            ['name' => 'Imran Qureshi', 'email' => 'imran@shop.test', 'customer_type' => 'returning'],
            ['name' => 'Hira Tariq', 'email' => 'hira@shop.test', 'customer_type' => 'returning'],
            ['name' => 'Danish Rafiq', 'email' => 'danish@shop.test', 'customer_type' => 'new'],
        ];
        $customerIds = [];
        foreach ($customerProfiles as $index => $profile) {
            $customerIds[$profile['name']] = DB::table('customers')->insertGetId([
                'name' => $profile['name'],
                'email' => $profile['email'],
                'password' => 'hash',
                'customer_type' => $profile['customer_type'],
                'created_at' => now()->subMonths(max(1, 14 - $index)),
                'updated_at' => now(),
            ]);
        }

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
                $buyer = $customerProfiles[array_rand($customerProfiles)];
                $oid = DB::table('orders')->insertGetId([
                    'customer_id' => $customerIds[$buyer['name']],
                    'city_id' => $city,
                    'total' => $total,
                    'status' => ['completed', 'processing', 'refunded'][array_rand(['completed', 'processing', 'refunded'])],
                    'country_code' => $country,
                    'customer_name' => $buyer['name'],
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

        $refundCursor = $start->copy()->startOfMonth();
        while ($refundCursor <= $end) {
            DB::table('rpt_refunds')->insert([
                'month_label' => $refundCursor->format('M Y'),
                'count' => random_int(8, 52),
            ]);
            $refundCursor->addMonth();
        }

        DB::table('rpt_customer_ltv')->insert([
            ['customer_name' => 'Ayesha Khan', 'order_count' => 412, 'lifetime_value' => 9840000],
            ['customer_name' => 'Hassan Ali', 'order_count' => 368, 'lifetime_value' => 8625000],
            ['customer_name' => 'Omar Siddiqui', 'order_count' => 341, 'lifetime_value' => 7912000],
            ['customer_name' => 'Zainab Malik', 'order_count' => 298, 'lifetime_value' => 6740000],
            ['customer_name' => 'Sana Iqbal', 'order_count' => 276, 'lifetime_value' => 6185000],
            ['customer_name' => 'Imran Qureshi', 'order_count' => 254, 'lifetime_value' => 5520000],
            ['customer_name' => 'Usman Raza', 'order_count' => 228, 'lifetime_value' => 4985000],
            ['customer_name' => 'Fatima Noor', 'order_count' => 196, 'lifetime_value' => 4210000],
            ['customer_name' => 'Maryam Shah', 'order_count' => 172, 'lifetime_value' => 3655000],
            ['customer_name' => 'Bilal Ahmed', 'order_count' => 148, 'lifetime_value' => 3120000],
        ]);

        DB::table('rpt_coupons')->insert([
            ['coupon_code' => 'EID25', 'discount_amount' => 88000],
            ['coupon_code' => 'WELCOME10', 'discount_amount' => 42000],
            ['coupon_code' => 'FREESHIP', 'discount_amount' => 19000],
        ]);

        DB::table('inventory_levels')->insert([
            ['product_name' => 'Linen Shirt', 'quantity' => 3, 'reorder_level' => 35, 'stock_value' => 13497],
            ['product_name' => 'Wireless Earbuds', 'quantity' => 5, 'reorder_level' => 42, 'stock_value' => 44995],
            ['product_name' => 'Cookbook Bundle', 'quantity' => 6, 'reorder_level' => 30, 'stock_value' => 14994],
            ['product_name' => 'Ceramic Mug Set', 'quantity' => 7, 'reorder_level' => 28, 'stock_value' => 20993],
            ['product_name' => 'Skincare Kit', 'quantity' => 9, 'reorder_level' => 32, 'stock_value' => 53991],
            ['product_name' => 'Organic Pantry Box', 'quantity' => 11, 'reorder_level' => 26, 'stock_value' => 38489],
            ['product_name' => 'Smart Watch', 'quantity' => 14, 'reorder_level' => 38, 'stock_value' => 223986],
            ['product_name' => 'Running Shoes', 'quantity' => 16, 'reorder_level' => 36, 'stock_value' => 191984],
            ['product_name' => 'Yoga Mat Pro', 'quantity' => 18, 'reorder_level' => 34, 'stock_value' => 62982],
            ['product_name' => 'Espresso Grinder', 'quantity' => 21, 'reorder_level' => 24, 'stock_value' => 251979],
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

        $reviewDistribution = [1 => 24, 2 => 41, 3 => 118, 4 => 256, 5 => 312];
        foreach ($reviewDistribution as $rating => $count) {
            for ($r = 0; $r < $count; $r++) {
                DB::table('product_reviews')->insert([
                    'product_id' => $products[array_rand($products)],
                    'rating' => $rating,
                ]);
            }
        }

        DB::table('rpt_shipping')->insert([
            ['carrier' => 'TCS', 'delivery_days' => 2.4, 'shipments' => 540],
            ['carrier' => 'Leopard', 'delivery_days' => 3.1, 'shipments' => 410],
            ['carrier' => 'DHL', 'delivery_days' => 1.8, 'shipments' => 220],
        ]);
    }
}
