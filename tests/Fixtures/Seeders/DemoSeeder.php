<?php

declare(strict_types=1);

namespace AliDev\AiReports\Tests\Fixtures\Seeders;

use Illuminate\Support\Facades\DB;

class DemoSeeder
{
    public static function run(): void
    {
        $cityId = DB::table('cities')->insertGetId(['name' => 'Karachi', 'country' => 'pk', 'created_at' => now(), 'updated_at' => now()]);
        $catId = DB::table('categories')->insertGetId(['name' => 'Vehicles', 'created_at' => now(), 'updated_at' => now()]);
        $userId = DB::table('users')->insertGetId([
            'name' => 'Ali',
            'email' => 'ali@test.test',
            'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
            'country' => 'pk',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $adId = DB::table('ads')->insertGetId([
            'user_id' => $userId,
            'city_id' => $cityId,
            'category_id' => $catId,
            'title' => 'Toyota Corolla 2018',
            'price' => 2500000,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('payments')->insert([
            'ad_id' => $adId,
            'amount' => 500,
            'card_number' => '4111111111111111',
            'cvv' => '123',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
