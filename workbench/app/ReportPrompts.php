<?php

declare(strict_types=1);

namespace Workbench\App;

final class ReportPrompts
{
    /** @return list<array{slug: string, title: string, prompt: string, file: string}> */
    public static function all(): array
    {
        return [
            ['slug' => 'sales-overview', 'title' => 'Sales overview', 'prompt' => 'Show sales overview KPI dashboard with revenue and orders', 'file' => '10-sales-overview.png'],
            ['slug' => 'daily-revenue', 'title' => 'Daily revenue', 'prompt' => 'Show daily revenue trend for the store', 'file' => '11-daily-revenue.png'],
            ['slug' => 'weekly-revenue', 'title' => 'Weekly revenue', 'prompt' => 'Weekly revenue bars by week', 'file' => '12-weekly-revenue.png'],
            ['slug' => 'monthly-revenue', 'title' => 'Monthly revenue', 'prompt' => 'Monthly revenue area trend', 'file' => '13-monthly-revenue.png'],
            ['slug' => 'yoy-revenue', 'title' => 'YoY revenue', 'prompt' => 'Year over year revenue comparison by month', 'file' => '14-yoy-revenue.png'],
            ['slug' => 'top-products', 'title' => 'Top products', 'prompt' => 'Top products by revenue', 'file' => '15-top-products.png'],
            ['slug' => 'category-share', 'title' => 'Categories', 'prompt' => 'Top categories category revenue share donut', 'file' => '16-category-share.png'],
            ['slug' => 'brands', 'title' => 'Brands', 'prompt' => 'Brand performance by revenue', 'file' => '17-brand-performance.png'],
            ['slug' => 'regions', 'title' => 'Regions', 'prompt' => 'Sales by country region report', 'file' => '18-regional-sales.png'],
            ['slug' => 'customers', 'title' => 'Customers', 'prompt' => 'New vs returning customer mix', 'file' => '19-customer-mix.png'],
            ['slug' => 'ltv', 'title' => 'Customer LTV', 'prompt' => 'Top customers lifetime value ranking', 'file' => '20-customer-ltv.png'],
            ['slug' => 'cohorts', 'title' => 'Cohorts', 'prompt' => 'Cohort retention heatmap', 'file' => '21-cohort-retention.png'],
            ['slug' => 'order-status', 'title' => 'Order status', 'prompt' => 'Orders by status donut', 'file' => '22-order-status.png'],
            ['slug' => 'heatmap', 'title' => 'Order heatmap', 'prompt' => 'Orders heatmap weekday hour pattern', 'file' => '23-order-heatmap.png'],
            ['slug' => 'payments', 'title' => 'Payments', 'prompt' => 'Payment method share breakdown', 'file' => '24-payment-methods.png'],
            ['slug' => 'refunds', 'title' => 'Refunds', 'prompt' => 'Refunds and returns rate trend', 'file' => '25-refunds-trend.png'],
            ['slug' => 'coupons', 'title' => 'Coupons', 'prompt' => 'Coupon discount performance', 'file' => '26-coupon-performance.png'],
            ['slug' => 'inventory', 'title' => 'Inventory', 'prompt' => 'Low stock inventory alert report', 'file' => '27-inventory-low-stock.png'],
            ['slug' => 'funnel', 'title' => 'Funnel', 'prompt' => 'Abandoned cart checkout funnel', 'file' => '28-checkout-funnel.png'],
            ['slug' => 'reviews', 'title' => 'Reviews', 'prompt' => 'Product reviews ratings distribution', 'file' => '29-review-ratings.png'],
            ['slug' => 'shipping', 'title' => 'Shipping', 'prompt' => 'Shipping delivery performance by carrier', 'file' => '30-shipping-performance.png'],
            ['slug' => 'annual', 'title' => 'Annual report', 'prompt' => 'Annual report revenue dashboard', 'file' => '31-annual-report.png'],
            ['slug' => 'weekly', 'title' => 'Weekly digest', 'prompt' => 'Weekly sales report digest', 'file' => '32-weekly-report.png'],
        ];
    }
}
