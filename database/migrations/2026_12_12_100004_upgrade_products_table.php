<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpgradeProductsTable extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->nullable()->after('id');
            $table->decimal('discount_price', 10, 2)->nullable()->after('price');
            $table->unsignedInteger('stock')->default(0)->after('discount_price');
            $table->boolean('is_featured')->default(false)->after('image');
            $table->boolean('is_trending')->default(false)->after('is_featured');
            $table->boolean('is_active')->default(true)->after('is_trending');
            $table->unsignedInteger('sold_count')->default(0)->after('is_active');
            $table->index(['is_active', 'created_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            // price: INT -> DECIMAL(10,2). Existing values are kept as they are.
            DB::statement('ALTER TABLE products MODIFY price DECIMAL(10,2) NOT NULL DEFAULT 0');

            Schema::table('products', function (Blueprint $table) {
                $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
            });
        }

        // Existing products had no stock column. Give them some stock so they stay buyable.
        DB::table('products')->update(['stock' => 10]);
    }

    public function down()
    {
        if (DB::getDriverName() === 'mysql') {
            Schema::table('products', function (Blueprint $table) {
                $table->dropForeign(['category_id']);
            });
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['is_active', 'created_at']);
            $table->dropColumn([
                'category_id', 'discount_price', 'stock', 'is_featured',
                'is_trending', 'is_active', 'sold_count',
            ]);
        });
    }
}
