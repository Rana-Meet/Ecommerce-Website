<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpgradeOrdersTable extends Migration
{
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('order_number', 32)->nullable()->after('id');
            $table->decimal('subtotal', 12, 2)->default(0)->after('total');
            $table->decimal('discount_total', 12, 2)->default(0)->after('subtotal');
            $table->decimal('shipping_amount', 12, 2)->default(0)->after('discount_total');
            $table->string('status', 20)->default('pending')->after('payment_mode');
            $table->string('payment_status', 20)->default('pending')->after('status');
            $table->string('customer_name')->nullable()->after('payment_status');
            $table->string('customer_email')->nullable()->after('customer_name');
            $table->string('customer_phone', 20)->nullable()->after('customer_email');
            $table->string('shipping_address')->nullable()->after('customer_phone');
            $table->string('city')->nullable()->after('shipping_address');
            $table->string('state')->nullable()->after('city');
            $table->string('postal_code', 10)->nullable()->after('state');
            $table->text('notes')->nullable()->after('postal_code');
            $table->boolean('stock_deducted')->default(false)->after('notes');
            $table->timestamp('cancelled_at')->nullable()->after('stock_deducted');
            $table->timestamp('delivered_at')->nullable()->after('cancelled_at');
        });

        // Give every existing order a number (ORD-000001 ...) and mark old ones as delivered-era history
        foreach (DB::table('orders')->select('id')->get() as $o) {
            DB::table('orders')->where('id', $o->id)->update([
                'order_number' => 'ORD-'.str_pad($o->id, 6, '0', STR_PAD_LEFT),
                'subtotal' => DB::raw('total'),
            ]);
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->unique('order_number');
            $table->index('status');
            $table->index('payment_status');
            $table->index(['user_id', 'created_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE orders MODIFY total DECIMAL(12,2) NOT NULL DEFAULT 0');
            DB::statement('ALTER TABLE orders MODIFY user_id BIGINT UNSIGNED NULL');

            // Old orders were saved with a hard-coded user_id = 1 that may not exist
            DB::table('orders')->whereNotIn('user_id', DB::table('users')->select('id'))->update(['user_id' => null]);

            Schema::table('orders', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down()
    {
        if (DB::getDriverName() === 'mysql') {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['order_number']);
            $table->dropIndex(['status']);
            $table->dropIndex(['payment_status']);
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropColumn([
                'order_number', 'subtotal', 'discount_total', 'shipping_amount', 'status',
                'payment_status', 'customer_name', 'customer_email', 'customer_phone',
                'shipping_address', 'city', 'state', 'postal_code', 'notes',
                'stock_deducted', 'cancelled_at', 'delivered_at',
            ]);
        });
    }
}
