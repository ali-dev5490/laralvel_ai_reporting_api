<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('code', 2)->unique();
            $table->string('name');
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained();
            $table->string('name');
        });

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->string('phone')->nullable();
                $table->string('cnic')->nullable();
                $table->string('api_token')->nullable();
                $table->text('encrypted_note')->nullable();
                $table->boolean('is_admin')->default(false);
                $table->string('country')->default('pk');
                $table->timestamps();
            });
        } else {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'phone')) {
                    $table->string('phone')->nullable();
                }
                if (! Schema::hasColumn('users', 'cnic')) {
                    $table->string('cnic')->nullable();
                }
                if (! Schema::hasColumn('users', 'api_token')) {
                    $table->string('api_token')->nullable();
                }
                if (! Schema::hasColumn('users', 'encrypted_note')) {
                    $table->text('encrypted_note')->nullable();
                }
                if (! Schema::hasColumn('users', 'is_admin')) {
                    $table->boolean('is_admin')->default(false);
                }
                if (! Schema::hasColumn('users', 'country')) {
                    $table->string('country')->default('pk');
                }
            });
        }

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('phone')->nullable();
            $table->string('customer_type')->default('new');
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained();
            $table->foreignId('brand_id')->constrained();
            $table->string('name');
            $table->decimal('price', 12, 2);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('city_id')->constrained();
            $table->decimal('total', 12, 2);
            $table->string('status')->default('completed');
            $table->string('country_code', 2)->default('pk');
            $table->string('customer_name')->nullable();
            $table->string('placed_on')->nullable();
            $table->string('week_label')->nullable();
            $table->string('month_label')->nullable();
            $table->string('month_key')->nullable();
            $table->string('year_label')->nullable();
            $table->string('weekday')->nullable();
            $table->string('hour_bucket')->nullable();
            $table->timestamp('placed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained();
            $table->string('method');
            $table->decimal('amount', 12, 2);
            $table->string('card_number')->nullable();
            $table->string('cvv')->nullable();
        });

        Schema::create('rpt_product_sales', function (Blueprint $table) {
            $table->id();
            $table->string('product_name');
            $table->string('category_name');
            $table->string('brand_name');
            $table->decimal('line_total', 12, 2);
        });

        Schema::create('rpt_payment_mix', function (Blueprint $table) {
            $table->id();
            $table->string('method');
            $table->unsignedInteger('count')->default(0);
        });

        Schema::create('rpt_customer_mix', function (Blueprint $table) {
            $table->id();
            $table->string('customer_type');
            $table->unsignedInteger('count')->default(0);
        });

        Schema::create('rpt_cohorts', function (Blueprint $table) {
            $table->id();
            $table->string('cohort_month');
            $table->unsignedTinyInteger('month_offset');
            $table->unsignedInteger('count')->default(0);
        });

        Schema::create('rpt_heatmaps', function (Blueprint $table) {
            $table->id();
            $table->string('weekday');
            $table->string('hour_bucket');
            $table->unsignedInteger('count')->default(0);
        });

        Schema::create('rpt_refunds', function (Blueprint $table) {
            $table->id();
            $table->string('month_label');
            $table->unsignedInteger('count')->default(0);
        });

        Schema::create('rpt_coupons', function (Blueprint $table) {
            $table->id();
            $table->string('coupon_code');
            $table->decimal('discount_amount', 12, 2);
        });

        Schema::create('inventory_levels', function (Blueprint $table) {
            $table->id();
            $table->string('product_name');
            $table->integer('quantity');
            $table->unsignedInteger('reorder_level')->default(10);
            $table->decimal('stock_value', 12, 2)->default(0);
        });

        Schema::create('rpt_customer_ltv', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name');
            $table->unsignedInteger('order_count')->default(0);
            $table->decimal('lifetime_value', 14, 2)->default(0);
        });

        Schema::create('rpt_funnel', function (Blueprint $table) {
            $table->id();
            $table->string('funnel_step');
            $table->unsignedInteger('count')->default(0);
        });

        Schema::create('product_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $table->unsignedTinyInteger('rating');
        });

        Schema::create('rpt_shipping', function (Blueprint $table) {
            $table->id();
            $table->string('carrier');
            $table->decimal('delivery_days', 8, 2);
            $table->unsignedInteger('shipments')->default(0);
        });

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->text('payload');
                $table->integer('last_activity');
            });
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'password_reset_tokens', 'sessions', 'rpt_shipping', 'product_reviews', 'rpt_funnel',
            'rpt_customer_ltv', 'inventory_levels', 'rpt_coupons', 'rpt_refunds', 'rpt_heatmaps', 'rpt_cohorts',
            'rpt_payment_mix', 'rpt_customer_mix', 'rpt_product_sales', 'payments', 'orders', 'products', 'brands',
            'categories', 'customers', 'users', 'cities', 'countries',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
