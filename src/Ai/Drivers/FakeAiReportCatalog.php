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
            self::def(['sales overview', 'kpi dashboard'], '{ orders(limit: 200, orderBy: "{\"placed_at\":\"desc\"}") { id total status placed_at country_code } }', ['title' => 'Sales overview', 'chart_type' => 'kpi', 'metrics' => ['total'], 'kpis' => [['label' => 'Revenue', 'key' => 'total', 'delta' => 12.4], ['label' => 'Orders', 'key' => 'id', 'delta' => 5.2]]], 'Executive KPI snapshot from live orders.'),
            self::def(['daily revenue'], '{ ordersAggregate(metric: "sum", column: "total", groupBy: ["placed_on"]) { group metrics } }', ['title' => 'Daily revenue', 'chart_type' => 'line', 'x' => 'placed_on', 'y' => 'revenue', 'metrics' => ['revenue']], 'Daily revenue line chart.'),
            self::def(['weekly revenue'], '{ ordersAggregate(metric: "sum", column: "total", groupBy: ["week_label"]) { group metrics } }', ['title' => 'Weekly revenue', 'chart_type' => 'bar', 'x' => 'week_label', 'y' => 'revenue'], 'Weekly revenue bars.'),
            self::def(['monthly revenue'], '{ ordersAggregate(metric: "sum", column: "total", groupBy: ["month_label"]) { group metrics } }', ['title' => 'Monthly revenue', 'chart_type' => 'area', 'x' => 'month_label', 'y' => 'revenue'], 'Monthly area trend.'),
            self::def(['year over year', 'yoy'], '{ ordersAggregate(metric: "sum", column: "total", groupBy: ["month_label","year_label"]) { group metrics } }', ['title' => 'YoY revenue', 'chart_type' => 'multi_line', 'x' => 'month_label', 'series' => ['2024', '2025']], 'Year-over-year comparison.'),
            self::def(['top products'], '{ rptProductSales(limit: 10, orderBy: "{\"line_total\":\"desc\"}") { product_name line_total category_name brand_name } }', ['title' => 'Top products', 'chart_type' => 'bar', 'x' => 'product_name', 'y' => 'line_total'], 'Top products by revenue.'),
            self::def(['top categories', 'category revenue'], '{ rptProductSalesAggregate(metric: "sum", column: "line_total", groupBy: ["category_name"]) { group metrics } }', ['title' => 'Category share', 'chart_type' => 'donut', 'x' => 'category_name', 'y' => 'line_total'], 'Category mix.'),
            self::def(['brand performance'], '{ rptProductSalesAggregate(metric: "sum", column: "line_total", groupBy: ["brand_name"]) { group metrics } }', ['title' => 'Brand performance', 'chart_type' => 'grouped_bar', 'x' => 'brand_name', 'y' => 'line_total'], 'Brand revenue bars.'),
            self::def(['sales by city', 'sales by country'], '{ ordersAggregate(metric: "sum", column: "total", groupBy: ["country_code"]) { group metrics } }', ['title' => 'Regional sales', 'chart_type' => 'bar', 'x' => 'country_code', 'y' => 'revenue'], 'Sales by country.'),
            self::def(['new vs returning'], '{ rptCustomerMix(limit: 10) { customer_type count } }', ['title' => 'Customer mix', 'chart_type' => 'donut', 'x' => 'customer_type'], 'New vs returning donut.'),
            self::def(['lifetime value', 'top customers'], '{ ordersAggregate(metric: "sum", column: "total", groupBy: ["customer_name"]) { group metrics } }', ['title' => 'Top customers', 'chart_type' => 'table', 'metrics' => ['revenue']], 'Customer LTV ranking.'),
            self::def(['cohort retention'], '{ rptCohorts(limit: 100) { cohort_month month_offset count } }', ['title' => 'Cohort retention', 'chart_type' => 'heatmap', 'heatmap' => ['x' => 'month_offset', 'y' => 'cohort_month']], 'Retention heatmap.'),
            self::def(['orders by status'], '{ ordersAggregate(metric: "count", column: "*", groupBy: ["status"]) { group metrics } }', ['title' => 'Orders by status', 'chart_type' => 'donut', 'x' => 'status'], 'Order status donut.'),
            self::def(['heatmap', 'weekday'], '{ rptHeatmaps(limit: 200) { weekday hour_bucket count } }', ['title' => 'Order heatmap', 'chart_type' => 'heatmap', 'heatmap' => ['x' => 'hour_bucket', 'y' => 'weekday']], 'Weekday/hour heatmap.'),
            self::def(['payment method'], '{ paymentsAggregate(metric: "count", column: "*", groupBy: ["method"]) { group metrics } }', ['title' => 'Payment methods', 'chart_type' => 'pie', 'x' => 'method'], 'Payment mix pie.'),
            self::def(['refund', 'returns'], '{ rptRefunds(limit: 24) { month_label count } }', ['title' => 'Refunds trend', 'chart_type' => 'line', 'x' => 'month_label', 'y' => 'count'], 'Refund trend line.'),
            self::def(['coupon', 'discount'], '{ rptCoupons(limit: 10) { coupon_code discount_amount } }', ['title' => 'Coupon performance', 'chart_type' => 'bar', 'x' => 'coupon_code', 'y' => 'discount_amount'], 'Coupon impact.'),
            self::def(['low stock', 'inventory'], '{ inventoryLevels(limit: 10, orderBy: "{\"quantity\":\"asc\"}") { product_name quantity stock_value } }', ['title' => 'Inventory alerts', 'chart_type' => 'table'], 'Low stock table.'),
            self::def(['abandoned cart', 'funnel'], '{ rptFunnel(limit: 10) { funnel_step count } }', ['title' => 'Checkout funnel', 'chart_type' => 'funnel', 'funnel_steps' => ['cart', 'checkout', 'payment', 'completed']], 'Funnel visualization.'),
            self::def(['reviews', 'ratings'], '{ productReviewsAggregate(metric: "count", column: "*", groupBy: ["rating"]) { group metrics } }', ['title' => 'Review ratings', 'chart_type' => 'bar', 'x' => 'rating', 'y' => 'count'], 'Rating distribution.'),
            self::def(['shipping', 'delivery'], '{ rptShipping(limit: 10) { carrier delivery_days shipments } }', ['title' => 'Shipping SLA', 'chart_type' => 'combo', 'x' => 'carrier', 'y' => 'delivery_days', 'secondary_axis' => 'shipments'], 'Shipping combo chart.'),
            self::def(['annual report'], '{ ordersAggregate(metric: "sum", column: "total", groupBy: ["month_label"]) { group metrics } }', ['title' => 'Annual report', 'chart_type' => 'combo', 'stacked' => true], 'Annual multi-metric dashboard.'),
            self::def(['weekly report', 'weekly sales'], '{ orders(limit: 12, orderBy: "{\"placed_at\":\"desc\"}") { id total status placed_at } }', ['title' => 'Weekly sales digest', 'chart_type' => 'table'], 'Weekly operational digest.'),
        ];
    }

    /** @param  list<string>  $keywords @param  array<string, mixed>  $spec */
    private static function def(array $keywords, string $gql, array $spec, string $summary): array
    {
        return ['keywords' => $keywords, 'graphql_query' => $gql, 'report_spec' => $spec, 'summary' => $summary];
    }
}
