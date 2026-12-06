<?php

declare(strict_types=1);

namespace AliDev\AiReports\Ai\Drivers;

final class FakeAiReportCatalog
{
    /** @return array{graphql_query: string, report_spec: array<string, mixed>, summary: string}|null */
    public static function match(string $question): ?array
    {
        $q = strtolower($question);
        foreach (self::definitions() as $def) {
            foreach ($def['keywords'] as $keyword) {
                if (str_contains($q, strtolower($keyword))) {
                    return [
                        'graphql_query' => $def['graphql_query'],
                        'report_spec' => $def['report_spec'],
                        'summary' => $def['summary'],
                    ];
                }
            }
        }

        return null;
    }

    /** @return list<array{keywords: list<string>, graphql_query: string, report_spec: array<string, mixed>, summary: string}> */
    private static function definitions(): array
    {
        return [
            self::def(
                ['sales overview', 'kpi dashboard'],
                '{ revenueTotal: ordersAggregate(metric: "sum", column: "total", groupBy: []) { group metrics } orderCount: ordersAggregate(metric: "count", column: "id", groupBy: []) { group metrics } trend: ordersAggregate(metric: "sum", column: "total", groupBy: ["placed_on"]) { group metrics } ordersTrend: ordersAggregate(metric: "count", column: "id", groupBy: ["placed_on"]) { group metrics } }',
                ['title' => 'Sales overview', 'chart_type' => 'kpi', 'rows_field' => 'trend', 'x' => 'placed_on', 'y' => 'revenue', 'metrics' => ['revenue', 'order_count'], 'series' => ['revenue', 'order_count'], 'secondary_axis' => 'order_count'],
                'Executive KPI snapshot with period-over-period deltas.'
            ),
            self::def(
                ['daily revenue'],
                '{ trend: ordersAggregate(metric: "sum", column: "total", groupBy: ["placed_on"]) { group metrics } ordersTrend: ordersAggregate(metric: "count", column: "id", groupBy: ["placed_on"]) { group metrics } }',
                ['title' => 'Daily revenue', 'chart_type' => 'multi_line', 'rows_field' => 'trend', 'x' => 'placed_on', 'y' => 'revenue', 'metrics' => ['revenue', 'order_count'], 'series' => ['revenue', 'order_count']],
                'Daily revenue and order volume.'
            ),
            self::def(
                ['weekly revenue'],
                '{ weeks: ordersAggregate(metric: "sum", column: "total", groupBy: ["week_label"]) { group metrics } }',
                ['title' => 'Weekly revenue', 'chart_type' => 'bar', 'rows_field' => 'weeks', 'x' => 'week_label', 'y' => 'revenue'],
                'Weekly revenue bars.'
            ),
            self::def(
                ['monthly revenue'],
                '{ months: ordersAggregate(metric: "sum", column: "total", groupBy: ["month_key"]) { group metrics } }',
                ['title' => 'Monthly revenue', 'chart_type' => 'area', 'rows_field' => 'months', 'x' => 'month_key', 'y' => 'revenue'],
                'Monthly area trend.'
            ),
            self::def(
                ['year over year', 'yoy'],
                '{ yoyRows: ordersAggregate(metric: "sum", column: "total", groupBy: ["year_label","month_key"]) { group metrics } }',
                ['title' => 'YoY revenue', 'chart_type' => 'multi_line', 'rows_field' => 'yoyRows', 'x' => 'month_key', 'series' => []],
                'Year-over-year comparison by calendar month.'
            ),
            self::def(
                ['top products'],
                '{ products: rptProductSales(limit: 10, orderBy: "{\"line_total\":\"desc\"}") { product_name line_total category_name brand_name } }',
                ['title' => 'Top products', 'chart_type' => 'bar', 'rows_field' => 'products', 'x' => 'product_name', 'y' => 'line_total'],
                'Top products by revenue.'
            ),
            self::def(
                ['top categories', 'category revenue'],
                '{ categories: rptProductSalesAggregate(metric: "sum", column: "line_total", groupBy: ["category_name"]) { group metrics } }',
                ['title' => 'Category share', 'chart_type' => 'donut', 'rows_field' => 'categories', 'x' => 'category_name', 'y' => 'line_total'],
                'Category mix.'
            ),
            self::def(
                ['brand performance'],
                '{ brands: rptProductSalesAggregate(metric: "sum", column: "line_total", groupBy: ["brand_name"]) { group metrics } }',
                ['title' => 'Brand performance', 'chart_type' => 'grouped_bar', 'rows_field' => 'brands', 'x' => 'brand_name', 'y' => 'line_total'],
                'Brand revenue bars.'
            ),
            self::def(
                ['sales by city', 'sales by country'],
                '{ regions: ordersAggregate(metric: "sum", column: "total", groupBy: ["country_code","status"]) { group metrics } }',
                ['title' => 'Regional sales', 'chart_type' => 'stacked_bar', 'rows_field' => 'regions', 'x' => 'country_code', 'y' => 'revenue', 'stacked' => true, 'series' => ['completed', 'processing', 'refunded']],
                'Regional stacked revenue by order status.'
            ),
            self::def(
                ['new vs returning'],
                '{ mix: rptCustomerMix(limit: 10) { customer_type count } }',
                ['title' => 'Customer mix', 'chart_type' => 'donut', 'rows_field' => 'mix', 'x' => 'customer_type', 'y' => 'count'],
                'New vs returning donut.'
            ),
            self::def(
                ['lifetime value', 'top customers'],
                '{ leaders: rptCustomerLtv(limit: 10, orderBy: "{\"lifetime_value\":\"desc\"}") { customer_name order_count lifetime_value } }',
                ['title' => 'Top customers', 'chart_type' => 'horizontal_bar', 'rows_field' => 'leaders', 'x' => 'customer_name', 'y' => 'lifetime_value', 'metrics' => ['lifetime_value', 'order_count'], 'dimensions' => ['customer_name']],
                'Customer LTV ranking.'
            ),
            self::def(
                ['cohort retention'],
                '{ cohorts: rptCohorts(limit: 200, orderBy: "{\"cohort_month\":\"asc\"}") { cohort_month month_offset count } }',
                ['title' => 'Cohort retention', 'chart_type' => 'heatmap', 'rows_field' => 'cohorts', 'heatmap' => ['x' => 'month_offset', 'y' => 'cohort_month', 'mode' => 'cohort']],
                'Retention cohort heatmap.'
            ),
            self::def(
                ['orders by status'],
                '{ statuses: ordersAggregate(metric: "count", column: "id", groupBy: ["status"]) { group metrics } }',
                ['title' => 'Orders by status', 'chart_type' => 'donut', 'rows_field' => 'statuses', 'x' => 'status', 'y' => 'order_count'],
                'Order status donut.'
            ),
            self::def(
                ['heatmap', 'weekday'],
                '{ heat: rptHeatmaps(limit: 200) { weekday hour_bucket count } }',
                ['title' => 'Order heatmap', 'chart_type' => 'heatmap', 'rows_field' => 'heat', 'heatmap' => ['x' => 'hour_bucket', 'y' => 'weekday', 'value' => 'count']],
                'Weekday/hour heatmap.'
            ),
            self::def(
                ['payment method'],
                '{ methods: rptPaymentMix(limit: 10) { method count } }',
                ['title' => 'Payment methods', 'chart_type' => 'pie', 'rows_field' => 'methods', 'x' => 'method', 'y' => 'count'],
                'Payment mix pie.'
            ),
            self::def(
                ['refund', 'returns'],
                '{ trend: ordersAggregate(metric: "sum", column: "total", groupBy: ["month_label"]) { group metrics } refundsTrend: rptRefunds(limit: 24) { month_label count } }',
                ['title' => 'Refunds trend', 'chart_type' => 'multi_line', 'rows_field' => 'trend', 'x' => 'month_label', 'y' => 'revenue', 'metrics' => ['revenue', 'refunds'], 'series' => ['revenue', 'refunds'], 'dual_axis' => true],
                'Revenue and refunds by month.'
            ),
            self::def(
                ['coupon', 'discount'],
                '{ coupons: rptCoupons(limit: 10) { coupon_code discount_amount } }',
                ['title' => 'Coupon performance', 'chart_type' => 'bar', 'rows_field' => 'coupons', 'x' => 'coupon_code', 'y' => 'discount_amount'],
                'Coupon impact.'
            ),
            self::def(
                ['low stock', 'inventory'],
                '{ stock: inventoryLevels(limit: 12, orderBy: "{\"quantity\":\"asc\"}") { product_name quantity reorder_level stock_value } }',
                ['title' => 'Inventory alerts', 'chart_type' => 'grouped_bar', 'rows_field' => 'stock', 'x' => 'product_name', 'y' => 'quantity', 'metrics' => ['quantity', 'reorder_level', 'stock_value'], 'series' => ['quantity', 'reorder_level'], 'inventory_critical' => true],
                'Low stock quantity vs reorder thresholds.'
            ),
            self::def(
                ['abandoned cart', 'funnel'],
                '{ funnel: rptFunnel(limit: 10, orderBy: "{\"id\":\"asc\"}") { funnel_step count } }',
                ['title' => 'Checkout funnel', 'chart_type' => 'funnel', 'rows_field' => 'funnel', 'funnel_steps' => ['cart', 'checkout', 'payment', 'completed']],
                'Funnel visualization.'
            ),
            self::def(
                ['reviews', 'ratings'],
                '{ ratings: productReviews(limit: 1000) { rating } }',
                ['title' => 'Review ratings', 'chart_type' => 'bar', 'rows_field' => 'ratings', 'x' => 'rating_label', 'y' => 'review_count', 'metrics' => ['review_count'], 'dimensions' => ['rating', 'rating_label']],
                'Star rating distribution and average score.'
            ),
            self::def(
                ['shipping', 'delivery'],
                '{ carriers: rptShipping(limit: 10) { carrier delivery_days shipments } }',
                ['title' => 'Shipping SLA', 'chart_type' => 'combo', 'rows_field' => 'carriers', 'x' => 'carrier', 'y' => 'delivery_days', 'secondary_axis' => 'shipments'],
                'Shipping combo chart.'
            ),
            self::def(
                ['annual report'],
                '{ revenueByMonth: ordersAggregate(metric: "sum", column: "total", groupBy: ["month_key"]) { group metrics } ordersByMonth: ordersAggregate(metric: "count", column: "id", groupBy: ["month_key"]) { group metrics } }',
                ['title' => 'Annual report', 'chart_type' => 'combo', 'rows_field' => 'revenueByMonth', 'x' => 'month_label', 'y' => 'revenue', 'secondary_axis' => 'order_count'],
                'Annual revenue and order combo.'
            ),
            self::def(
                ['weekly report', 'weekly sales'],
                '{ revenueTotal: ordersAggregate(metric: "sum", column: "total", groupBy: []) { group metrics } orderCount: ordersAggregate(metric: "count", column: "id", groupBy: []) { group metrics } trend: ordersAggregate(metric: "sum", column: "total", groupBy: ["placed_on"]) { group metrics } ordersTrend: ordersAggregate(metric: "count", column: "id", groupBy: ["placed_on"]) { group metrics } }',
                ['title' => 'Weekly sales digest', 'chart_type' => 'kpi', 'rows_field' => 'trend', 'x' => 'placed_on', 'y' => 'revenue'],
                'Weekly operational digest.'
            ),
        ];
    }

    /** @param  list<string>  $keywords @param  array<string, mixed>  $spec */
    private static function def(array $keywords, string $gql, array $spec, string $summary): array
    {
        return ['keywords' => $keywords, 'graphql_query' => $gql, 'report_spec' => $spec, 'summary' => $summary];
    }
}
