<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The existing `carts` table already behaves like a "cart_items" table
 * (one row per user + product), so it is upgraded instead of duplicated.
 */
class UpgradeCartsTable extends Migration
{
    public function up()
    {
        // 1. Remove rows that point to users/products that no longer exist
        //    (the old code stored every item with the hard-coded user_id = 1).
        DB::table('carts')->whereNotIn('user_id', DB::table('users')->select('id'))->delete();
        DB::table('carts')->whereNotIn('product_id', DB::table('products')->select('id'))->delete();

        // 2. Merge duplicate (user_id, product_id) rows into a single row
        $dupes = DB::table('carts')
            ->select('user_id', 'product_id', DB::raw('SUM(quantity) as qty'), DB::raw('MIN(id) as keep_id'))
            ->groupBy('user_id', 'product_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($dupes as $d) {
            DB::table('carts')->where('id', $d->keep_id)->update(['quantity' => (int) $d->qty]);
            DB::table('carts')
                ->where('user_id', $d->user_id)
                ->where('product_id', $d->product_id)
                ->where('id', '!=', $d->keep_id)
                ->delete();
        }

        // 3. Constraints
        Schema::table('carts', function (Blueprint $table) {
            $table->unique(['user_id', 'product_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            Schema::table('carts', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            });
        }
    }

    public function down()
    {
        if (DB::getDriverName() === 'mysql') {
            Schema::table('carts', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->dropForeign(['product_id']);
            });
        }

        Schema::table('carts', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'product_id']);
        });
    }
}
