<?php

declare(strict_types=1);

namespace AliDev\AiReports\Tests\Fixtures\Seeders;

use Workbench\Database\Seeders\EcommerceSeeder;

class DemoSeeder
{
    public static function run(): void
    {
        (new EcommerceSeeder)->run(false);
    }
}
